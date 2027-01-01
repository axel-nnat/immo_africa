import { beforeEach, describe, expect, it } from "vitest";
import { readFavorites, toggleFavorite } from "./favorites";

beforeEach(() => window.localStorage.clear());

describe("favoris sans compte", () => {
  it("ajoute puis retire une annonce", () => {
    expect(toggleFavorite(12)).toBe(true);
    expect(toggleFavorite(7)).toBe(true);
    expect(readFavorites()).toEqual([7, 12]);
    expect(toggleFavorite(12)).toBe(false);
    expect(readFavorites()).toEqual([7]);
  });

  it("ignore une valeur abîmée", () => {
    window.localStorage.setItem("immoafrica_favoris", "{pas du json");
    expect(readFavorites()).toEqual([]);
  });
});
