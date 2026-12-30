import { describe, expect, it } from "vitest";
import { DEFAULT_SHARE_IMAGE, excerpt, pageMetadata } from "./seo";

describe("aperçus de partage", () => {
  it("coupe une description trop longue au dernier mot entier", () => {
    const text = "Studio meublé lumineux ".repeat(20);
    const result = excerpt(text, 60);
    expect(result.length).toBeLessThanOrEqual(60);
    expect(result.endsWith("…")).toBe(true);
    expect(result).not.toMatch(/\s…$/);
  });

  it("garde un texte court tel quel, espaces nettoyés", () => {
    expect(excerpt("  Deux   chambres  ")).toBe("Deux chambres");
  });

  it("remplit Open Graph et Twitter avec le titre, la description et la photo", () => {
    const metadata = pageMetadata({
      title: "Studio — 85 000 FCFA/mois",
      description: "Bonamoussadi, Douala",
      path: "/annonce/7",
      image: { url: "https://cdn.test/photo.jpg", alt: "Studio" },
    });
    expect(metadata.openGraph).toMatchObject({ title: "Studio — 85 000 FCFA/mois", description: "Bonamoussadi, Douala", url: "/annonce/7", locale: "fr_FR" });
    expect(metadata.openGraph?.images).toEqual([{ url: "https://cdn.test/photo.jpg", alt: "Studio" }]);
    expect(metadata.twitter).toMatchObject({ card: "summary_large_image" });
  });

  it("laisse l'image par défaut du site quand l'annonce n'a pas de photo", () => {
    expect(pageMetadata({ title: "A", description: "B", path: "/" }).openGraph?.images).toEqual([DEFAULT_SHARE_IMAGE]);
  });
});
