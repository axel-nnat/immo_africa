import Link from "next/link";
import type { FilteredSearchResponse } from "@/lib/types";
import { ListingCard } from "./ListingCard";

export function ResultsList({ response, currentSearchParams }: { response: FilteredSearchResponse; currentSearchParams: URLSearchParams }) {
  const { results, pagination } = response;
  if (results.length === 0) return <div className="rounded-[14px] border border-hairline bg-surface p-6 text-center"><p className="text-sm text-ink-soft">Aucune annonce ne correspond à ces critères pour l&rsquo;instant. Essayez d&rsquo;élargir la zone ou le budget.</p></div>;
  function pageHref(page: number): string { const params = new URLSearchParams(currentSearchParams); params.set("page", String(page)); return `/recherche?${params.toString()}`; }
  return <div className="flex flex-col gap-3"><p className="text-sm text-ink-soft"><span className="font-mono font-medium text-ink">{pagination.total}</span> {pagination.total > 1 ? "annonces trouvées" : "annonce trouvée"}</p><div className="flex flex-col gap-2">{results.map((listing) => <ListingCard key={listing.id} listing={listing} />)}</div>{pagination.total_pages > 1 && <nav className="flex items-center justify-center gap-3 pt-2" aria-label="Pagination">{pagination.page > 1 && <Link href={pageHref(pagination.page - 1)} className="rounded-full border border-hairline px-3 py-1.5 text-sm text-ink-soft hover:border-forest hover:text-forest">Précédent</Link>}<span className="text-sm text-ink-muted">Page {pagination.page} / {pagination.total_pages}</span>{pagination.page < pagination.total_pages && <Link href={pageHref(pagination.page + 1)} className="rounded-full border border-hairline px-3 py-1.5 text-sm text-ink-soft hover:border-forest hover:text-forest">Suivant</Link>}</nav>}</div>;
}
