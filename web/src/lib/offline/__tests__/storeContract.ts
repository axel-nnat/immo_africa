import { describe, expect, it } from "vitest";
import { OFFLINE_SCHEMA_VERSION } from "../constants";
import type { OfflineSnapshot } from "../snapshot";
import type { OfflineStore } from "../store";

export function makeSnapshot(id: string, savedAt = 1): OfflineSnapshot {
  return {
    id,
    savedAt,
    schemaVersion: OFFLINE_SCHEMA_VERSION,
    detail: { id, title: `Annonce ${id}` },
    inspection: null,
  };
}

/**
 * Suite « contrat » : à exécuter sur CHAQUE implémentation de OfflineStore
 * (MemoryStore ici ; indexedDbStore avec fake-indexeddb au lot 8B-1, étape P2).
 * `create` doit retourner un stockage vide et indépendant à chaque appel.
 */
export function runStoreContract(name: string, create: () => OfflineStore | Promise<OfflineStore>): void {
  describe(`contrat OfflineStore — ${name}`, () => {
    it("get retourne undefined pour une annonce inconnue", async () => {
      const store = await create();
      expect(await store.get("nope")).toBeUndefined();
    });

    it("put puis get restitue l'instantané", async () => {
      const store = await create();
      await store.put(makeSnapshot("1"), 50);
      expect(await store.get("1")).toEqual(makeSnapshot("1"));
    });

    it("list retourne la plus récente d'abord", async () => {
      const store = await create();
      for (const id of ["1", "2", "3"]) await store.put(makeSnapshot(id), 50);
      expect((await store.list()).map((s) => s.id)).toEqual(["3", "2", "1"]);
    });

    it("re-put : pas de doublon, passage en tête, contenu mis à jour", async () => {
      const store = await create();
      for (const id of ["1", "2", "3"]) await store.put(makeSnapshot(id), 50);
      await store.put({ ...makeSnapshot("1"), detail: { id: "1", title: "Mise à jour" } }, 50);
      const list = await store.list();
      expect(list.map((s) => s.id)).toEqual(["1", "3", "2"]);
      expect(list[0]?.detail.title).toBe("Mise à jour");
    });

    it("put sous la capacité n'évince rien", async () => {
      const store = await create();
      expect(await store.put(makeSnapshot("1"), 3)).toEqual([]);
    });

    it("put au-delà de la capacité évince le moins récent et le retourne", async () => {
      const store = await create();
      for (const id of ["1", "2", "3"]) await store.put(makeSnapshot(id), 3);
      expect(await store.put(makeSnapshot("4"), 3)).toEqual(["1"]);
      expect((await store.list()).map((s) => s.id)).toEqual(["4", "3", "2"]);
      expect(await store.get("1")).toBeUndefined();
    });

    it("jamais plus de `capacity` annonces visibles (50 : bornes 49/50/51)", async () => {
      const store = await create();
      for (let i = 1; i <= 51; i++) {
        await store.put(makeSnapshot(String(i)), 50);
        expect((await store.list()).length).toBeLessThanOrEqual(50);
      }
      const ids = (await store.list()).map((s) => s.id);
      expect(ids).toHaveLength(50);
      expect(ids).not.toContain("1");
      expect(ids[0]).toBe("51");
    });

    it("réduire la capacité évince plusieurs annonces, plus ancienne d'abord", async () => {
      const store = await create();
      for (const id of ["1", "2", "3", "4"]) await store.put(makeSnapshot(id), 50);
      expect(await store.put(makeSnapshot("5"), 2)).toEqual(["1", "2", "3"]);
      expect((await store.list()).map((s) => s.id)).toEqual(["5", "4"]);
    });

    it("delete retire l'annonce et son rang", async () => {
      const store = await create();
      for (const id of ["1", "2"]) await store.put(makeSnapshot(id), 50);
      await store.delete("2");
      expect((await store.list()).map((s) => s.id)).toEqual(["1"]);
      await store.delete("inconnue"); // sans erreur
    });

    it("clear vide tout", async () => {
      const store = await create();
      await store.put(makeSnapshot("1"), 50);
      await store.clear();
      expect(await store.list()).toEqual([]);
    });
  });
}
