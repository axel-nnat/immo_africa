import { describe, expect, it } from "vitest";
import { mapOwnerListing, ownerState } from "./ownerListings";

describe("owner listings", () => {
  it("separates a fresh draft from a listing sent back for correction", () => {
    expect(ownerState({ status: "draft", moderation_message: null })).toBe("draft");
    expect(ownerState({ status: "draft", moderation_message: "Ajoutez une photo." })).toBe("correction");
    expect(ownerState({ status: "pending_moderation", moderation_message: null })).toBe("review");
  });

  it("keeps photo identifiers and processing state", () => {
    const listing = mapOwnerListing({
      id: 3,
      status: "draft",
      photo_urls: [
        { id: "a", medium_url: "https://img.test/a.jpg", status: "processed" },
        { id: "b", medium_url: null, status: "failed" },
        "https://img.test/ancienne.jpg",
      ],
    });
    expect(listing.photos).toEqual([
      { id: "a", url: "https://img.test/a.jpg", failed: false },
      { id: "b", url: null, failed: true },
    ]);
  });
});
