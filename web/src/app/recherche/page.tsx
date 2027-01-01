import type { Metadata } from "next";
import { pageMetadata } from "@/lib/seo";
import { searchListings } from "@/lib/api";
import type { SearchCriteria, SearchResponse, ListingSearchResult } from "@/lib/types";
import { isGroupedResponse } from "@/lib/types";
import { SearchFilters } from "@/components/search/SearchFilters";
import { ResultsList } from "@/components/search/ResultsList";
import { GroupedResults } from "@/components/search/GroupedResults";
import { SearchMap } from "@/components/search/SearchMap";
import { ResultsLayout } from "@/components/search/ResultsLayout";
import { SaveSearch } from "@/components/search/SaveSearch";
import { Notice } from "@/components/primitives";
import { CacheSearchResults } from "@/lib/offline/CacheSearchResults";

export const metadata: Metadata = pageMetadata({
  title: "Annonces — ImmoAfrica",
  description: "Toutes les annonces vérifiées : logements, locaux commerciaux et salles à Douala, Yaoundé et Kribi. Cherchez par repère ou quartier.",
  path: "/recherche",
});
export const dynamic = "force-dynamic";
type RawSearchParams = Record<string, string | string[] | undefined>;

function toSearchCriteria(raw: RawSearchParams): SearchCriteria { const get = (key: string): string | undefined => { const value = raw[key]; return Array.isArray(value) ? value[0] : value; }; const criteria: SearchCriteria = {}; if (get("q")) criteria.q = get("q"); if (get("usage_class")) criteria.usage_class = get("usage_class") as SearchCriteria["usage_class"]; if (get("city")) criteria.city = get("city"); if (get("neighborhood")) criteria.neighborhood = get("neighborhood"); if (get("price_min")) criteria.price_min = Number(get("price_min")); if (get("price_max")) criteria.price_max = Number(get("price_max")); if (get("bedrooms_min")) criteria.bedrooms_min = Number(get("bedrooms_min")); if (get("furnished") === "1") criteria.furnished = true; if (get("has_tour") === "1") criteria.has_tour = true; if (get("sort")) criteria.sort = get("sort") as SearchCriteria["sort"]; if (get("page")) criteria.page = Number(get("page")); return criteria; }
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
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-5 px-4 pb-18 pt-6 sm:gap-6 sm:px-6 sm:pt-8">
      <h1 className="title-page">Annonces</h1>
      <SearchFilters />
      {/* Sans résultat, le bloc vide propose déjà d'être prévenu. */}
      {listings.length > 0 && <SaveSearch />}
      {response ? (
        <>
          <CacheSearchResults listings={listings} />
          <ResultsLayout
            list={
              isGroupedResponse(response) ? (
                <GroupedResults response={response} currentSearchParams={urlParams} />
              ) : (
                <ResultsList response={response} currentSearchParams={urlParams} />
              )
            }
            map={
              <>
                <div className="h-[65vh] min-h-[360px] lg:h-[560px]">
                  <SearchMap listings={listings} />
                </div>
                <p className="text-sm text-ink-soft">Les positions sont approximatives, à une centaine de mètres près.</p>
              </>
            }
          />
        </>
      ) : (
        <Notice tone="error">La recherche ne répond pas pour le moment. Réessayez dans quelques instants.</Notice>
      )}
    </main>
  );
}
