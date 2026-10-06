import { OFFLINE_LISTING_CAPACITY } from "./constants";
import { touch } from "./lruIndex";
import type { OfflineSnapshot } from "./snapshot";

/**
 * Contrat commun à tous les stockages (mémoire, IndexedDB).
 * `put` DOIT être atomique : l'écriture et l'éviction se font ensemble, de sorte qu'aucun état
 * observable ne contienne plus de `capacity` annonces, même après une coupure.
 */
export interface OfflineStore {
  get(id: string): Promise<OfflineSnapshot | undefined>;
  /** Plus récemment consultée d'abord. */
  list(): Promise<OfflineSnapshot[]>;
  /** Enregistre, place en tête, évince au-delà de `capacity`. Retourne les ids évincés (plus ancien d'abord). */
  put(snapshot: OfflineSnapshot, capacity?: number): Promise<string[]>;
  delete(id: string): Promise<void>;
  clear(): Promise<void>;
}

export class MemoryStore implements OfflineStore {
  private order: string[] = [];
  private readonly items = new Map<string, OfflineSnapshot>();

  async get(id: string): Promise<OfflineSnapshot | undefined> {
    const found = this.items.get(id);
    return found ? structuredClone(found) : undefined;
  }

  async list(): Promise<OfflineSnapshot[]> {
    return this.order.flatMap((id) => {
      const found = this.items.get(id);
      return found ? [structuredClone(found)] : [];
    });
  }

  async put(
    snapshot: OfflineSnapshot,
    capacity: number = OFFLINE_LISTING_CAPACITY,
  ): Promise<string[]> {
    const { order, evicted } = touch(this.order, snapshot.id, capacity);
    this.items.set(snapshot.id, structuredClone(snapshot));
    for (const id of evicted) this.items.delete(id);
    this.order = order;
    return evicted;
  }

  async delete(id: string): Promise<void> {
    this.items.delete(id);
    this.order = this.order.filter((existing) => existing !== id);
  }

  async clear(): Promise<void> {
    this.items.clear();
    this.order = [];
  }
}
