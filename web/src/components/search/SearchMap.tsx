"use client";

import dynamic from "next/dynamic";
import type { ListingSearchResult } from "@/lib/types";

const SearchMapClient = dynamic(() => import("./SearchMapClient").then((mod) => mod.SearchMapClient), { ssr: false, loading: () => <div className="flex h-full w-full items-center justify-center rounded-[14px] bg-hairline"><p className="text-sm text-ink-muted">Chargement de la carte…</p></div> });

export function SearchMap({ listings }: { listings: ListingSearchResult[] }) { return <SearchMapClient listings={listings} />; }
