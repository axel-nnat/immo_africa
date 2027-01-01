import { describe, expect, it } from "vitest";
import { keyFacts, serviceFacts } from "./ListingFacts";
import { distanceLabel } from "./NearbyPlaces";

describe("informations de l’annonce", () => {
  it("met l’essentiel en avant, dans l’ordre", () => {
    const labels = keyFacts({ bedrooms: 2, bathrooms: 1, furnished: true, floor: 0 }, 60, null).map((fact) => fact.label);
    expect(labels).toEqual(["2 chambres", "1 douche", "60 m²", "Meublé", "Rez-de-chaussée"]);
  });

  it("liste les services puis les équipements en plus", () => {
    const labels = serviceFacts({ electricity: "prepaid_own", water: "forage", guard: true }, ["climatisation"]).map((fact) => fact.label);
    expect(labels).toEqual(["Compteur prépayé individuel", "Forage", "Gardien", "Climatisation"]);
  });

  it("donne la distance et le temps à pied", () => {
    expect(distanceLabel(340)).toBe("340 m · 4 min à pied");
    expect(distanceLabel(1250)).toBe("1,3 km · 16 min à pied");
  });
});
