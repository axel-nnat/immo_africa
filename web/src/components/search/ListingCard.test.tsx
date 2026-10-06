import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import { ListingCard } from "./ListingCard";
import type { ListingSearchResult } from "@/lib/types";

afterEach(cleanup);

describe("ListingCard", () => {
  it("links the search result to its detail page", () => {
    const listing: ListingSearchResult = {
      id: 34,
      usage_class: "residential",
      usage_class_label: "Résidentiel",
      property_type: "apartment",
      price_period: "month",
      price_period_label: "Par mois",
      title: "Appartement à louer",
      excerpt: null,
      price: 180_000,
      surface_m2: 65,
      city: "Douala",
      neighborhood: "Akwa",
      landmark: null,
      amenities: [],
      indice_immoafrica: null,
      is_boosted: false,
      lat: null,
      lng: null,
      thumbnail_url: null,
    };

    render(<ListingCard listing={listing} />);

    expect(screen.getByRole("link", { name: "Voir l'annonce Appartement à louer" }).getAttribute("href")).toBe(
      "/annonce/34",
    );
  });
});
