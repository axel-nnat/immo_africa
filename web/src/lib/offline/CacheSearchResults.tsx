"use client";

import { useEffect } from "react";
import { listingCache } from "./runtime";
import type { ListingSearchResult } from "@/lib/types";

export function CacheSearchResults({ listings }: { listings: ListingSearchResult[] }) {
  useEffect(() => {
    void Promise.all(
      listings.map(async (listing) => {
        const existing = await listingCache.getCached(listing.id);
        if (existing) {
          await listingCache.recordView(existing.detail, existing.inspection);
          return;
        }

        await listingCache.recordView({
          id: listing.id,
          title: listing.title,
          description: listing.excerpt,
          usage_class: listing.usage_class,
          property_type: listing.property_type,
          price_period: listing.price_period,
          price: listing.price,
          surface_m2: listing.surface_m2,
          city: listing.city,
          neighborhood: listing.neighborhood,
          landmark: listing.landmark,
          display_location: [listing.landmark, listing.neighborhood, listing.city]
            .filter((part): part is string => Boolean(part))
            .join(", "),
          amenities: listing.amenities,
          photo_urls: listing.thumbnail_url ? [listing.thumbnail_url] : [],
        });
      }),
    );
  }, [listings]);

  return null;
}
