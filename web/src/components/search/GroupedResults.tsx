import Link from "next/link";
import type { GroupedSearchResponse, UsageClass } from "@/lib/types";
import { USAGE_OPTIONS } from "@/lib/listingOptions";
import { ListingCard } from "./ListingCard";
import { hasSearchFilters, NoResults } from "./NoResults";

export function GroupedResults({
  response,
  currentSearchParams,
}: {
  response: GroupedSearchResponse;
  currentSearchParams: URLSearchParams;
}) {
  const groups = USAGE_OPTIONS.map((option) => ({ ...option, group: response.grouped_by_usage_class[option.value] })).filter(
    ({ group }) => (group?.total ?? 0) > 0,
  );
  if (groups.length === 0) return <NoResults hasFilters={hasSearchFilters(currentSearchParams)} />;

  function seeAllHref(usageClass: UsageClass): string {
    const params = new URLSearchParams(currentSearchParams);
    params.set("usage_class", usageClass);
    params.delete("page");
    return `/recherche?${params.toString()}`;
  }

  return (
    <div className="flex flex-col gap-8">
      {groups.map(({ value, label, group }) => (
        <section key={value} aria-label={label} className="flex flex-col gap-4">
          <div className="flex flex-wrap items-baseline justify-between gap-2">
            <h2 className="title-section">
              {label} <span className="font-sans text-base font-normal text-ink-soft">({group.total})</span>
            </h2>
            {group.total > group.results.length && (
              <Link href={seeAllHref(value)} className="link">
                Tout voir
              </Link>
            )}
          </div>
          {group.results.map((listing) => (
            <ListingCard key={listing.id} listing={listing} />
          ))}
        </section>
      ))}
    </div>
  );
}
