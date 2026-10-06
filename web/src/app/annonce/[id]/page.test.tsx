import { describe, expect, it, vi } from "vitest";
import { getInspection, getListing, ListingApiError } from "@/lib/api/listings";
import ListingPage from "./page";

vi.mock("@/lib/api/listings", async (importOriginal) => {
  const actual = await importOriginal<typeof import("@/lib/api/listings")>();
  return {
    ...actual,
    getInspection: vi.fn(),
    getListing: vi.fn(),
  };
});

vi.mock("next/navigation", () => ({
  notFound: () => {
    throw new Error("NEXT_HTTP_ERROR_FALLBACK;404");
  },
}));

describe("listing detail route", () => {
  it("does not render an unpublished listing returned as not found by the API", async () => {
    vi.mocked(getListing).mockRejectedValue(new ListingApiError("not_found", "Cette annonce est introuvable.", 404));
    vi.mocked(getInspection).mockResolvedValue(null);

    await expect(ListingPage({ params: Promise.resolve({ id: "55" }) })).rejects.toThrow(
      "NEXT_HTTP_ERROR_FALLBACK;404",
    );
  });
});
