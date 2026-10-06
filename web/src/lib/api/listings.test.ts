import { describe, expect, it, vi } from "vitest";
import { ListingApiError, getInspection, getListing, mapApiListing } from "./listings";

describe("mapApiListing", () => {
  it("maps available public fields and selects the medium photo variant", () => {
    const listing = mapApiListing({
      id: 8,
      usage_class: "residential",
      title: "Appartement",
      photo_urls: [
        { thumbnail_url: "https://img.test/thumb.jpg", medium_url: "https://img.test/medium.jpg" },
      ],
    });

    expect(listing.id).toBe(8);
    expect(listing.photo_urls).toEqual(["https://img.test/medium.jpg"]);
    expect(listing.title).toBe("Appartement");
  });

  it("maps missing and null optional fields to safe empty values", () => {
    expect(mapApiListing({ id: 12, title: null, photo_urls: null, amenities: null })).toMatchObject({
      id: 12,
      title: null,
      display_location: null,
      photo_urls: [],
      amenities: [],
      charges: null,
      deposit_amount: null,
    });
  });

  it("rejects a response without a valid listing id", () => {
    expect(() => mapApiListing({ title: "Annonce sans identifiant" })).toThrow(ListingApiError);
  });
});

describe("listing API requests", () => {
  it("classifies an unpublished listing response as not found", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response("", { status: 404 })));

    await expect(getListing(44)).rejects.toMatchObject({ kind: "not_found", status: 404 });
  });

  it("treats a missing inspection as optional", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response("", { status: 404 })));

    await expect(getInspection(44)).resolves.toBeNull();
  });

  it("classifies API outages as unavailable", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response("", { status: 503 })));

    await expect(getListing(44)).rejects.toMatchObject({ kind: "unavailable", status: 503 });
  });
});
