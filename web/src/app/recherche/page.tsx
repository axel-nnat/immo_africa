import type { Metadata } from "next";
import { searchListings } from "@/lib/api";
import type { SearchCriteria, SearchResponse, ListingSearchResult } from "@/lib/types";
import { isGroupedResponse } from "@/lib/types";
import { SearchFilters } from "@/components/search/SearchFilters";
import { ResultsList } from "@/components/search/ResultsList";
import { GroupedResults } from "@/components/search/GroupedResults";
import { SearchMap } from "@/components/search/SearchMap";
import { SaveSearch } from "@/components/search/SaveSearch";
import { Notice } from "@/components/primitives";
import { CacheSearchResults } from "@/lib/offline/CacheSearchResults";

export const metadata: Metadata = { title: "Annonces — ImmoAfrica" };
export const dynamic = "force-dynamic";
type RawSearchParams = Record<string, string | string[] | undefined>;

function toSearchCriteria(raw: RawSearchParams): SearchCriteria { const get = (key: string): string | undefined => { const value = raw[key]; return Array.isArray(value) ? value[0] : value; }; const criteria: SearchCriteria = {}; if (get("q")) criteria.q = get("q"); if (get("usage_class")) criteria.usage_class = get("usage_class") as SearchCriteria["usage_class"]; if (get("city")) criteria.city = get("city"); if (get("neighborhood")) criteria.neighborhood = get("neighborhood"); if (get("price_min")) criteria.price_min = Number(get("price_min")); if (get("price_max")) criteria.price_max = Number(get("price_max")); if (get("sort")) criteria.sort = get("sort") as SearchCriteria["sort"]; if (get("page")) criteria.page = Number(get("page")); return criteria; }
function toUrlSearchParams(raw: RawSearchParams): URLSearchParams { const params = new URLSearchParams(); for (const [key, value] of Object.entries(raw)) { if (value === undefined) continue; if (Array.isArray(value)) value.forEach((item) => params.append(key, item)); else params.set(key, value); } return params; }

export default async function RecherchePage({ searchParams }: { searchParams: Promise<RawSearchParams> }) {
  const rawParams = await searchParams;
  const urlParams = toUrlSearchParams(rawParams);

  let response: SearchResponse | null = null;
  try {
    response = await searchListings(toSearchCriteria(rawParams));
  } catch (error) {
    console.error("Recherche indisponible.", error);
  }

  const listings: ListingSearchResult[] = !response
    ? []
    : isGroupedResponse(response)
      ? Object.values(response.grouped_by_usage_class).flatMap((group) => group.results)
      : response.results;

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-6 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Annonces</h1>
      <SearchFilters />
      <SaveSearch />
      {response ? (
        <div className="grid items-start gap-6 lg:grid-cols-[1.75fr_1fr]">
          <CacheSearchResults listings={listings} />
          <div className="min-w-0">
            {isGroupedResponse(response) ? (
              <GroupedResults response={response} currentSearchParams={urlParams} />
            ) : (
              <ResultsList response={response} currentSearchParams={urlParams} />
            )}
          </div>
          <div className="flex flex-col gap-2 lg:sticky lg:top-4">
            <div className="h-[420px] lg:h-[560px]">
              <SearchMap listings={listings} />
            </div>
            <p className="text-sm text-ink-soft">Les positions sont approximatives, à une centaine de mètres près.</p>
          </div>
        </div>
      ) : (
        <Notice tone="error">La recherche ne répond pas pour le moment. Réessayez dans quelques instants.</Notice>
      )}
    </main>
  );
}
