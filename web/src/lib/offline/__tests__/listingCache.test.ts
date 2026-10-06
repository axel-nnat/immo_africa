import { describe, expect, it } from "vitest";
import { OFFLINE_SCHEMA_VERSION } from "../constants";
import { createListingCache } from "../listingCache";
import { MemoryStore } from "../store";
import type { OfflineStore } from "../store";
import { makeSnapshot } from "./storeContract";

const listing = (n: number) => ({ id: n, title: `Annonce ${n}`, price: 50000 + n });

describe("listingCache", () => {
  it("52 consultations distinctes : seules les 50 dernières restent, les 2 premières sont absentes", async () => {
    const cache = createListingCache(new MemoryStore());
    for (let n = 1; n <= 52; n++) expect(await cache.recordView(listing(n))).toBe(true);
    const ids = (await cache.listCached()).map((s) => s.id);
    expect(ids).toHaveLength(50);
    expect(ids[0]).toBe("52");
    expect(ids).not.toContain("1");
    expect(ids).not.toContain("2");
    expect(ids).toContain("3");
    expect(await cache.getCached(1)).toBeUndefined();
    expect((await cache.getCached(3))?.id).toBe("3");
  });

  it("reconsulter une annonce la remonte sans doublon", async () => {
    const cache = createListingCache(new MemoryStore());
    for (const n of [1, 2, 3]) await cache.recordView(listing(n));
    await cache.recordView(listing(1));
    expect((await cache.listCached()).map((s) => s.id)).toEqual(["1", "3", "2"]);
  });

  it("ne stocke aucune donnée privée", async () => {
    const cache = createListingCache(new MemoryStore());
    await cache.recordView({ ...listing(9), phone: "SECRET-PHONE", risk_score: 80 });
    expect(JSON.stringify(await cache.getCached(9))).not.toContain("SECRET");
  });

  it("isStale applique la règle des 7 jours avec l'horloge injectée", async () => {
    let clock = 0;
    const cache = createListingCache(new MemoryStore(), { now: () => clock });
    await cache.recordView(listing(1));
    const snapshot = (await cache.getCached(1))!;
    clock = 7 * 86_400_000;
    expect(cache.isStale(snapshot)).toBe(false);
    clock += 1;
    expect(cache.isStale(snapshot)).toBe(true);
  });

  describe("quota", () => {
    function quotaStore(failures: number, capacities: number[]): OfflineStore {
      const inner = new MemoryStore();
      let remaining = failures;
      return {
        get: (id) => inner.get(id),
        list: () => inner.list(),
        delete: (id) => inner.delete(id),
        clear: () => inner.clear(),
        async put(snapshot, capacity) {
          capacities.push(capacity ?? -1);
          if (remaining-- > 0) throw Object.assign(new Error("quota"), { name: "QuotaExceededError" });
          return inner.put(snapshot, capacity);
        },
      };
    }

    it("un dépassement de quota : réessaie une fois avec 5 entrées de moins, puis réussit", async () => {
      const capacities: number[] = [];
      const cache = createListingCache(quotaStore(1, capacities));
      expect(await cache.recordView(listing(1))).toBe(true);
      expect(capacities).toEqual([50, 45]);
    });

    it("deux dépassements : abandonne en silence (false), sans exception", async () => {
      const capacities: number[] = [];
      const cache = createListingCache(quotaStore(2, capacities));
      await expect(cache.recordView(listing(1))).resolves.toBe(false);
      expect(capacities).toEqual([50, 45]);
    });

    it("une autre erreur ne déclenche aucune seconde tentative", async () => {
      const capacities: number[] = [];
      const store = quotaStore(0, capacities);
      const failing: OfflineStore = { ...store, put: async () => { capacities.push(50); throw new Error("autre"); } };
      const cache = createListingCache(failing);
      await expect(cache.recordView(listing(1))).resolves.toBe(false);
      expect(capacities).toEqual([50]);
    });
  });

  it("un schéma obsolète provoque une purge complète", async () => {
    const store = new MemoryStore();
    await store.put({ ...makeSnapshot("old"), schemaVersion: OFFLINE_SCHEMA_VERSION - 1 }, 50);
    const cache = createListingCache(store);
    expect(await cache.listCached()).toEqual([]);
    expect(await store.list()).toEqual([]);
  });

  it("ne lève jamais d'exception, même si le stockage est cassé", async () => {
    const broken: OfflineStore = {
      get: async () => { throw new Error("boom"); },
      list: async () => { throw new Error("boom"); },
      put: async () => { throw new Error("boom"); },
      delete: async () => { throw new Error("boom"); },
      clear: async () => { throw new Error("boom"); },
    };
    const cache = createListingCache(broken);
    await expect(cache.recordView(listing(1))).resolves.toBe(false);
    await expect(cache.getCached(1)).resolves.toBeUndefined();
    await expect(cache.listCached()).resolves.toEqual([]);
  });

  it("une annonce sans identifiant n'est pas enregistrée et ne casse rien", async () => {
    const cache = createListingCache(new MemoryStore());
    await expect(cache.recordView({ title: "sans id" })).resolves.toBe(false);
  });
});
