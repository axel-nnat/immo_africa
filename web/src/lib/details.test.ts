import { describe, expect, it } from "vitest";
import { availabilityLabel, isRecent, mapDetails, shortFacts } from "./details";

describe("détails d’un bien", () => {
  it("ne garde que les valeurs connues", () => {
    expect(mapDetails({ bedrooms: 2, furnished: true, electricity: "prepaid_own", water: "piscine", floor: 99, guard: "oui" })).toEqual({
      bedrooms: 2,
      furnished: true,
      electricity: "prepaid_own",
    });
    expect(mapDetails(null)).toEqual({});
  });

  it("résume chambres et meublé pour les cartes", () => {
    expect(shortFacts(2, true)).toEqual(["2 chambres", "Meublé"]);
    expect(shortFacts(1, false)).toEqual(["1 chambre"]);
    expect(shortFacts(null, undefined)).toEqual([]);
  });

  it("dit si le bien est libre maintenant ou à partir de quand", () => {
    const today = new Date("2027-01-10T12:00:00Z");
    expect(availabilityLabel("2027-01-05", today)).toBe("Disponible maintenant");
    expect(availabilityLabel("2027-02-01", today)).toBe("Disponible dès le 1 février");
    expect(availabilityLabel(null, today)).toBeNull();
  });

  it("repère une annonce récente", () => {
    const now = new Date("2027-01-10T12:00:00Z");
    expect(isRecent("2027-01-08T12:00:00Z", 7, now)).toBe(true);
    expect(isRecent("2026-12-20T12:00:00Z", 7, now)).toBe(false);
  });
});
