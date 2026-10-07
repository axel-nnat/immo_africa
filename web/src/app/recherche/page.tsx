import { searchListings, SearchApiError } from "@/lib/api";
import type { SearchCriteria, ListingSearchResult } from "@/lib/types";
import { isGroupedResponse } from "@/lib/types";
import { SearchFilters } from "@/components/search/SearchFilters";
import { ResultsList } from "@/components/search/ResultsList";
import { GroupedResults } from "@/components/search/GroupedResults";
import { SearchMap } from "@/components/search/SearchMap";
import { CacheSearchResults } from "@/lib/offline/CacheSearchResults";

export const dynamic = "force-dynamic";
type RawSearchParams = Record<string, string | string[] | undefined>;

function toSearchCriteria(raw: RawSearchParams): SearchCriteria { const get = (key: string): string | undefined => { const value = raw[key]; return Array.isArray(value) ? value[0] : value; }; const criteria: SearchCriteria = {}; if (get("q")) criteria.q = get("q"); if (get("usage_class")) criteria.usage_class = get("usage_class") as SearchCriteria["usage_class"]; if (get("city")) criteria.city = get("city"); if (get("neighborhood")) criteria.neighborhood = get("neighborhood"); if (get("price_min")) criteria.price_min = Number(get("price_min")); if (get("price_max")) criteria.price_max = Number(get("price_max")); if (get("sort")) criteria.sort = get("sort") as SearchCriteria["sort"]; if (get("page")) criteria.page = Number(get("page")); return criteria; }
function toUrlSearchParams(raw: RawSearchParams): URLSearchParams { const params = new URLSearchParams(); for (const [key, value] of Object.entries(raw)) { if (value === undefined) continue; if (Array.isArray(value)) value.forEach((item) => params.append(key, item)); else params.set(key, value); } return params; }

export default async function RecherchePage({ searchParams }: { searchParams: Promise<RawSearchParams> }) { const rawParams = await searchParams; const criteria = toSearchCriteria(rawParams); const urlParams = toUrlSearchParams(rawParams); let response; try { response = await searchListings(criteria); } catch (error) { const message = error instanceof SearchApiError ? error.message : "Impossible de joindre le serveur ImmoAfrica. Vérifiez que l'API tourne bien en local."; return <div className="mx-auto flex max-w-5xl flex-col gap-4 px-4 py-8"><SearchFilters /><div className="rounded-[14px] border border-hairline bg-terracotta-tint p-6"><p className="text-sm font-medium text-terracotta">{message}</p></div></div>; } const mapListings: ListingSearchResult[] = isGroupedResponse(response) ? Object.values(response.grouped_by_usage_class).flatMap((group) => group.results) : response.results; return <div className="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-6"><CacheSearchResults listings={mapListings} /><SearchFilters /><div className="grid grid-cols-1 gap-4 lg:grid-cols-2"><div className="min-w-0">{isGroupedResponse(response) ? <GroupedResults response={response} currentSearchParams={urlParams} /> : <ResultsList response={response} currentSearchParams={urlParams} />}</div><div className="h-[420px] lg:sticky lg:top-4 lg:h-[calc(100vh-6rem)]"><SearchMap listings={mapListings} /></div></div></div>; }
