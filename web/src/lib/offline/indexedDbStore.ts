import {
  OFFLINE_DB_NAME,
  OFFLINE_DB_VERSION,
  OFFLINE_META_ORDER_KEY,
  OFFLINE_STORE_LISTINGS,
  OFFLINE_STORE_META,
  OFFLINE_LISTING_CAPACITY,
} from "./constants";
import { touch } from "./lruIndex";
import type { OfflineSnapshot } from "./snapshot";
import type { OfflineStore } from "./store";

interface MetaRecord {
  key: string;
  value: string[];
}

function requestResult<T>(request: IDBRequest<T>): Promise<T> {
  return new Promise((resolve, reject) => {
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error ?? new Error("La requête IndexedDB a échoué."));
  });
}

function transactionDone(transaction: IDBTransaction): Promise<void> {
  return new Promise((resolve, reject) => {
    transaction.oncomplete = () => resolve();
    transaction.onabort = () =>
      reject(transaction.error ?? new Error("La transaction IndexedDB a été annulée."));
    transaction.onerror = () =>
      reject(transaction.error ?? new Error("La transaction IndexedDB a échoué."));
  });
}

export class IndexedDbStore implements OfflineStore {
  private database: Promise<IDBDatabase> | null = null;

  constructor(
    private readonly databaseName = OFFLINE_DB_NAME,
    private readonly factory?: IDBFactory,
  ) {}

  private open(): Promise<IDBDatabase> {
    this.database ??= new Promise((resolve, reject) => {
      const factory = this.factory ?? globalThis.indexedDB;
      if (!factory) {
        reject(new Error("IndexedDB n’est pas disponible dans cet environnement."));
        return;
      }
      const request = factory.open(this.databaseName, OFFLINE_DB_VERSION);
      request.onupgradeneeded = () => {
        const database = request.result;
        if (!database.objectStoreNames.contains(OFFLINE_STORE_LISTINGS)) {
          database.createObjectStore(OFFLINE_STORE_LISTINGS, { keyPath: "id" });
        }
        if (!database.objectStoreNames.contains(OFFLINE_STORE_META)) {
          database.createObjectStore(OFFLINE_STORE_META, { keyPath: "key" });
        }
      };
      request.onsuccess = () => resolve(request.result);
      request.onerror = () =>
        reject(request.error ?? new Error("Impossible d’ouvrir le cache hors-ligne."));
      request.onblocked = () => reject(new Error("L’ouverture du cache hors-ligne est bloquée."));
    });

    return this.database;
  }

  async get(id: string): Promise<OfflineSnapshot | undefined> {
    const database = await this.open();
    const transaction = database.transaction(OFFLINE_STORE_LISTINGS, "readonly");
    const done = transactionDone(transaction);
    const result = await requestResult(
      transaction.objectStore(OFFLINE_STORE_LISTINGS).get(id) as IDBRequest<
        OfflineSnapshot | undefined
      >,
    );
    await done;
    return result;
  }

  async list(): Promise<OfflineSnapshot[]> {
    const database = await this.open();
    const transaction = database.transaction(
      [OFFLINE_STORE_LISTINGS, OFFLINE_STORE_META],
      "readonly",
    );
    const done = transactionDone(transaction);
    const listings = transaction.objectStore(OFFLINE_STORE_LISTINGS);
    const [items, meta] = await Promise.all([
      requestResult(listings.getAll() as IDBRequest<OfflineSnapshot[]>),
      requestResult(
        transaction
          .objectStore(OFFLINE_STORE_META)
          .get(OFFLINE_META_ORDER_KEY) as IDBRequest<MetaRecord | undefined>,
      ),
    ]);
    await done;

    const byId = new Map(items.map((item) => [item.id, item]));
    const ordered = (meta?.value ?? []).flatMap((id) => {
      const item = byId.get(id);
      return item ? [item] : [];
    });
    const orderedIds = new Set(ordered.map((item) => item.id));

    return ordered.concat(items.filter((item) => !orderedIds.has(item.id)));
  }

  async put(
    snapshot: OfflineSnapshot,
    capacity: number = OFFLINE_LISTING_CAPACITY,
  ): Promise<string[]> {
    const database = await this.open();
    const transaction = database.transaction(
      [OFFLINE_STORE_LISTINGS, OFFLINE_STORE_META],
      "readwrite",
    );
    const done = transactionDone(transaction);
    const listings = transaction.objectStore(OFFLINE_STORE_LISTINGS);
    const metaStore = transaction.objectStore(OFFLINE_STORE_META);
    const orderRequest = metaStore.get(OFFLINE_META_ORDER_KEY) as IDBRequest<
      MetaRecord | undefined
    >;
    let evicted: string[] = [];

    orderRequest.onsuccess = () => {
      const order = orderRequest.result?.value ?? [];
      const next = touch(order, snapshot.id, capacity);
      evicted = next.evicted;
      listings.put(snapshot);
      for (const id of evicted) listings.delete(id);
      metaStore.put({ key: OFFLINE_META_ORDER_KEY, value: next.order } satisfies MetaRecord);
    };

    await done;
    return evicted;
  }

  async delete(id: string): Promise<void> {
    const database = await this.open();
    const transaction = database.transaction(
      [OFFLINE_STORE_LISTINGS, OFFLINE_STORE_META],
      "readwrite",
    );
    const done = transactionDone(transaction);
    const metaStore = transaction.objectStore(OFFLINE_STORE_META);
    const orderRequest = metaStore.get(OFFLINE_META_ORDER_KEY) as IDBRequest<
      MetaRecord | undefined
    >;
    orderRequest.onsuccess = () => {
      transaction.objectStore(OFFLINE_STORE_LISTINGS).delete(id);
      metaStore.put({
        key: OFFLINE_META_ORDER_KEY,
        value: (orderRequest.result?.value ?? []).filter((existing) => existing !== id),
      } satisfies MetaRecord);
    };
    await done;
  }

  async clear(): Promise<void> {
    const database = await this.open();
    const transaction = database.transaction(
      [OFFLINE_STORE_LISTINGS, OFFLINE_STORE_META],
      "readwrite",
    );
    const done = transactionDone(transaction);
    transaction.objectStore(OFFLINE_STORE_LISTINGS).clear();
    transaction.objectStore(OFFLINE_STORE_META).clear();
    await done;
  }
}
