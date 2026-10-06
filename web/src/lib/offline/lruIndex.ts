import { OFFLINE_LISTING_CAPACITY } from "./constants";

/** Ordre de récence : l'élément 0 est le plus récemment consulté. */
export interface TouchResult {
  order: string[];
  /** Identifiants évincés, du plus ancien au moins ancien. */
  evicted: string[];
}

function assertCapacity(capacity: number): void {
  if (!Number.isInteger(capacity) || capacity < 1) {
    throw new RangeError(`Capacité invalide : ${String(capacity)}`);
  }
}

/**
 * Marque `id` comme consulté : il passe en tête sans doublon. Si la taille dépasse
 * `capacity`, les identifiants les moins récents sont évincés (51e consultation → la plus ancienne part).
 */
export function touch(
  order: readonly string[],
  id: string,
  capacity: number = OFFLINE_LISTING_CAPACITY,
): TouchResult {
  assertCapacity(capacity);
  const next = [id, ...order.filter((existing) => existing !== id)];
  return {
    order: next.slice(0, capacity),
    evicted: next.slice(capacity).reverse(),
  };
}

export function remove(order: readonly string[], id: string): string[] {
  return order.filter((existing) => existing !== id);
}
