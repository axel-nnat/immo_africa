import Link from "next/link";
import type { FilteredSearchResponse } from "@/lib/types";
import { ListingCard } from "./ListingCard";
import { hasSearchFilters, NoResults } from "./NoResults";

export function ResultsList({
  response,
  currentSearchParams,
}: {
  response: FilteredSearchResponse;
  currentSearchParams: URLSearchParams;
}) {
  const { results, pagination } = response;
  if (results.length === 0) return <NoResults hasFilters={hasSearchFilters(currentSearchParams)} />;

  function pageHref(page: number): string {
    const params = new URLSearchParams(currentSearchParams);
    params.set("page", String(page));
    return `/recherche?${params.toString()}`;
  }

  return (
    <div className="flex flex-col gap-4">
      <p className="font-semibold">
        {pagination.total} {pagination.total > 1 ? "annonces" : "annonce"}
      </p>
      {results.map((listing) => (
        <ListingCard key={listing.id} listing={listing} />
      ))}
      {pagination.total_pages > 1 && (
        <nav className="flex items-center justify-center gap-3 pt-2" aria-label="Pagination">
          {pagination.page > 1 && (
            <Link href={pageHref(pagination.page - 1)} className="btn btn-secondary">
              Précédent
            </Link>
          )}
          <span className="text-ink-soft">
            Page {pagination.page} sur {pagination.total_pages}
          </span>
          {pagination.page < pagination.total_pages && (
            <Link href={pageHref(pagination.page + 1)} className="btn btn-secondary">
              Suivant
            </Link>
          )}
        </nav>
      )}
    </div>
  );
}
