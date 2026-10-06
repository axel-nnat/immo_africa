import { describe, expect, it } from "vitest";
import { MS_PER_DAY, OFFLINE_SCHEMA_VERSION } from "../constants";
import { isStale, photoUrlsToPrecache, toOfflineSnapshot } from "../snapshot";

const TRAP = {
  id: 42,
  title: "Studio meublé à Bonamoussadi",
  price: 85000,
  amenities: ["eau 24h/24", "groupe électrogène"],
  phone: "SECRET-PHONE-691000000",
  whatsapp: "SECRET-WA-691000001",
  risk_score: 77,
  moderation_message: "SECRET-MODERATION-NOTE",
  moderation_reason_code: "SECRET-CODE",
  token: "SECRET-TOKEN",
  owner: { name: "Propriétaire", phone: "SECRET-OWNER-PHONE" },
  champ_futur_inconnu: "SECRET-UNKNOWN",
  photos: [
    { medium: "https://cdn.example/m1.jpg", thumbnail: "https://cdn.example/t1.jpg", token: "SECRET-IN-PHOTO" },
  ],
};

describe("toOfflineSnapshot — liste blanche", () => {
  const snapshot = toOfflineSnapshot(TRAP, null, { now: 1_000 });
  const serialized = JSON.stringify(snapshot);

  it("conserve uniquement les champs publics autorisés", () => {
    expect(snapshot.id).toBe("42");
    expect(snapshot.detail.title).toBe("Studio meublé à Bonamoussadi");
    expect(snapshot.detail.price).toBe(85000);
    expect(snapshot.detail.amenities).toEqual(["eau 24h/24", "groupe électrogène"]);
  });

  it("ne laisse passer aucune valeur piégée", () => {
    expect(serialized).not.toContain("SECRET");
  });

  it("ignore les champs hors liste, y compris inconnus ou futurs", () => {
    expect(Object.keys(snapshot.detail)).not.toContain("owner");
    expect(Object.keys(snapshot.detail)).not.toContain("champ_futur_inconnu");
  });

  it("supprime les clés privées imbriquées dans un champ autorisé", () => {
    expect(JSON.stringify(snapshot.detail.photos)).not.toContain("token");
    expect(JSON.stringify(snapshot.detail.photos)).toContain("m1.jpg");
  });

  it("horodate avec la date fournie et la version de schéma courante", () => {
    expect(snapshot.savedAt).toBe(1_000);
    expect(snapshot.schemaVersion).toBe(OFFLINE_SCHEMA_VERSION);
    expect(snapshot.inspection).toBeNull();
  });

  it("applique la même liste blanche à l'inspection", () => {
    const withInspection = toOfflineSnapshot(
      { id: "7" },
      { indice: 80, categories: [{ name: "Sécurité", score: 4 }], risk_score: 9, moderation_message: "SECRET" },
    );
    expect(withInspection.inspection).toEqual({ indice: 80, categories: [{ name: "Sécurité", score: 4 }] });
  });

  it("remplace les nombres non finis par null et écarte fonctions et undefined", () => {
    const result = toOfflineSnapshot({ id: 1, price: Number.NaN, charges: undefined, title: () => "x" });
    expect(result.detail.price).toBeNull();
    expect("charges" in result.detail).toBe(false);
    expect("title" in result.detail).toBe(false);
  });

  it.each([undefined, null, "", "   ", Number.NaN, {}])("refuse un identifiant inexploitable (%s)", (id) => {
    expect(() => toOfflineSnapshot({ id })).toThrow(TypeError);
  });
});

describe("photoUrlsToPrecache", () => {
  const photo = (n: number) => ({ medium: `https://cdn.example/m${n}.jpg`, large: `https://cdn.example/l${n}.jpg` });

  it.each([
    [0, 0],
    [1, 1],
    [3, 3],
    [10, 3],
  ])("%i photo(s) → %i URL", (count, expected) => {
    const photos = Array.from({ length: count }, (_, i) => photo(i + 1));
    expect(photoUrlsToPrecache({ photos })).toHaveLength(expected);
  });

  it("choisit la variante medium en priorité, dans l'ordre", () => {
    expect(photoUrlsToPrecache({ photos: [photo(1), photo(2)] })).toEqual([
      "https://cdn.example/m1.jpg",
      "https://cdn.example/m2.jpg",
    ]);
  });

  it("accepte une liste de chaînes, élimine doublons et schémas non http(s)", () => {
    const urls = photoUrlsToPrecache({
      photo_urls: [
        "https://cdn.example/a.jpg",
        "https://cdn.example/a.jpg",
        "javascript:alert(1)",
        "data:image/png;base64,AAAA",
        "pas une url",
        "https://cdn.example/b.jpg",
      ],
    });
    expect(urls).toEqual(["https://cdn.example/a.jpg", "https://cdn.example/b.jpg"]);
  });

  it("retourne une liste vide sans photos", () => {
    expect(photoUrlsToPrecache({})).toEqual([]);
  });
});

describe("isStale — 7 jours", () => {
  const base = { savedAt: 1_000_000 };
  it("exactement 7 jours : pas encore ancien", () => {
    expect(isStale(base, base.savedAt + 7 * MS_PER_DAY)).toBe(false);
  });
  it("7 jours et 1 ms : ancien", () => {
    expect(isStale(base, base.savedAt + 7 * MS_PER_DAY + 1)).toBe(true);
  });
  it("hier : récent", () => {
    expect(isStale(base, base.savedAt + MS_PER_DAY)).toBe(false);
  });
});

describe("compatibilité avec les interfaces TypeScript", () => {
  it("accepte une interface (sans signature d'index) comme détail d'annonce", () => {
    interface ListingDetailLike {
      id: number;
      title: string;
    }
    const detail: ListingDetailLike = { id: 5, title: "Local commercial à Akwa" };
    expect(toOfflineSnapshot(detail).detail.title).toBe("Local commercial à Akwa");
    expect(photoUrlsToPrecache(detail)).toEqual([]);
  });
});
