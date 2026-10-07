"use client";

import { useEffect } from "react";
import type { ListingDetail, PublicInspection } from "@/lib/api/listings";
import { listingCache } from "./runtime";

export function CacheListingView({
  detail,
  inspection,
}: {
  detail: ListingDetail;
  inspection: PublicInspection | null;
}) {
  useEffect(() => {
    void listingCache.recordView(detail, inspection);
  }, [detail, inspection]);

  return null;
}
