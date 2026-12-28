import { describe, expect, it } from "vitest";
import { initialFields, parseAmount, parseSurface, photoError, stepError, toPayload } from "./publishForm";

const complete = {
  ...initialFields(null),
  title: " Studio à Akwa ",
  neighborhood: "Akwa",
  position: { lat: 4.05, lng: 9.7 },
  price: "180 000 FCFA",
};

describe("publish form", () => {
  it.each([
    ["180 000", 180000],
    ["180.000", 180000],
    ["180\u202f000 FCFA", 180000],
    ["", null],
  ])("reads the amount %j", (text, expected) => expect(parseAmount(text)).toBe(expected));

  it("refuses unreadable numbers instead of guessing", () => {
    expect(parseAmount("environ 100")).toBeNaN();
    expect(parseAmount("-5")).toBeNaN();
    expect(parseSurface("92,5")).toBe(92.5);
    expect(parseSurface("grand")).toBeNaN();
  });

  it("names what is missing at each step", () => {
    const empty = initialFields(null);
    expect(stepError(1, empty)).toBe("Donnez un titre à votre annonce.");
    expect(stepError(2, empty)).toBe("Indiquez le quartier.");
    expect(stepError(2, { ...complete, position: null })).toBe("Touchez la carte pour placer le bien.");
    expect(stepError(3, empty)).toBe("Indiquez un prix pour continuer.");
    expect([1, 2, 3].map((step) => stepError(step, complete))).toEqual([null, null, null]);
  });

  it("builds the API payload", () => {
    expect(toPayload(complete)).toMatchObject({
      usage_class: "residential",
      property_type: "studio",
      title: "Studio à Akwa",
      price: 180000,
      charges: null,
      landmark: null,
      lat: 4.05,
    });
  });

  it("checks photos before sending them", () => {
    expect(photoError({ name: "a.jpg", type: "image/jpeg", size: 1000 })).toBeNull();
    expect(photoError({ name: "a.heic", type: "image/heic", size: 1000 })).toContain("JPG, PNG ou WebP");
    expect(photoError({ name: "b.png", type: "image/png", size: 9 * 1024 * 1024 })).toContain("8 Mo");
  });
});
