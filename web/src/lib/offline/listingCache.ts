import {
  OFFLINE_LISTING_CAPACITY,
  OFFLINE_QUOTA_EXTRA_EVICTION,
  OFFLINE_SCHEMA_VERSION,
} from "./constants";
import { isStale as snapshotIsStale, toOfflineSnapshot } from "./snapshot";
import type { OfflineSnapshot, SnapshotOptions } from "./snapshot";
import type { OfflineStore } from "./store";

export interface ListingCache {
  /** Mémorise une annonce affichée. Ne lève JAMAIS d'exception : retourne false en cas d'échec. */
  recordView(detail: object, inspection?: object | null): Promise<boolean>;
  getCached(id: string | number): Promise<OfflineSnapshot | undefined>;
  /** Plus récemment consultée d'abord. */
  listCached(): Promise<OfflineSnapshot[]>;
  isStale(snapshot: OfflineSnapshot): boolean;
}

export interface ListingCacheOptions {
  now?: () => number;
  capacity?: number;
  snapshot?: Pick<SnapshotOptions, "listingFields" | "inspectionFields">;
}

function isQuotaError(error: unknown): boolean {
  return (
    typeof error === "object" &&
    error !== null &&
    "name" in error &&
    (error as { name?: unknown }).name === "QuotaExceededError"
  );
}

export function createListingCache(
  store: OfflineStore,
  options: ListingCacheOptions = {},
): ListingCache {
  const now = options.now ?? Date.now;
  const capacity = options.capacity ?? OFFLINE_LISTING_CAPACITY;
  let schemaChecked: Promise<void> | null = null;

  /** Version de schéma différente : purge complète (une seule vérification par instance). */
  function ensureSchema(): Promise<void> {
    schemaChecked ??= (async () => {
      try {
        const stored = await store.list();
        if (stored.some((item) => item.schemaVersion !== OFFLINE_SCHEMA_VERSION)) {
          await store.clear();
        }
      } catch {
        /* le cache ne doit jamais faire échouer une page */
      }
    })();
    return schemaChecked;
  }

  return {
    async recordView(detail, inspection) {
      try {
        await ensureSchema();
        const snapshot = toOfflineSnapshot(detail, inspection, {
          now: now(),
          ...options.snapshot,
        });
        try {
          await store.put(snapshot, capacity);
          return true;
        } catch (error) {
          if (!isQuotaError(error)) return false;
          // Quota dépassé : évince 5 entrées de plus, réessaie une fois, puis abandonne.
          await store.put(snapshot, Math.max(1, capacity - OFFLINE_QUOTA_EXTRA_EVICTION));
          return true;
        }
      } catch {
        return false;
      }
    },

    async getCached(id) {
      try {
        await ensureSchema();
        return await store.get(String(id));
      } catch {
        return undefined;
      }
    },

    async listCached() {
      try {
        await ensureSchema();
        return await store.list();
      } catch {
        return [];
      }
    },

    isStale(snapshot) {
      return snapshotIsStale(snapshot, now());
    },
  };
}
