import { describe, expect, it } from "vitest";
import { pageName, sourceName, trend } from "./StatsDashboard";

describe("tableau de bord", () => {
  it("donne des noms lisibles aux pages et aux sources", () => {
    expect(pageName("/", null)).toBe("Accueil");
    expect(pageName("/annonce/12", "Studio à Bonamoussadi")).toBe("Annonce : Studio à Bonamoussadi");
    expect(pageName("/annonce/12", null)).toBe("Annonce n° 12");
    expect(sourceName("facebook.com")).toBe("Facebook");
    expect(sourceName(null)).toContain("WhatsApp");
  });

  it("calcule l'évolution par rapport à la période précédente", () => {
    expect(trend(30, 20)).toBe(50);
    expect(trend(10, 20)).toBe(-50);
    expect(trend(5, 0)).toBeNull();
  });
});
