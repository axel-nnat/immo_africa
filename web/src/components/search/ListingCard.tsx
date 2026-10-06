import Link from "next/link";
import Image from "next/image";
import type { ListingSearchResult } from "@/lib/types";
import { formatFcfa, formatPricePeriodSuffix, formatSurface } from "@/lib/format";
import { UsageBadge, IndiceChip, BoostedBadge } from "@/components/primitives";

export function ListingCard({ listing, compact = false }: { listing: ListingSearchResult; compact?: boolean }) {
  return (
    <Link
      href={`/annonce/${listing.id}`}
      aria-label={`Voir l'annonce ${listing.title ?? "sans titre"}`}
      className="block rounded-[14px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest"
    >
      <article className="flex gap-3 rounded-[14px] border border-hairline bg-surface p-3 transition-shadow hover:shadow-sm">
        <div className={`shrink-0 overflow-hidden rounded-[10px] bg-hairline ${compact ? "h-16 w-16" : "h-24 w-24"}`}>
          {listing.thumbnail_url ? <Image src={listing.thumbnail_url} alt={listing.title ?? "Photo de l'annonce"} width={320} height={320} unoptimized className="h-full w-full object-cover" /> : <div className="flex h-full w-full items-center justify-center text-xs text-ink-muted">Pas de photo</div>}
        </div>
        <div className="flex min-w-0 flex-1 flex-col gap-1.5">
          <h3 className="truncate font-serif text-base font-medium text-ink">{listing.title ?? "Annonce sans titre"}</h3>
          <div className="flex flex-wrap items-center gap-1.5"><UsageBadge usageClass={listing.usage_class} /><IndiceChip value={listing.indice_immoafrica} />{listing.is_boosted && <BoostedBadge />}</div>
          <div className="mt-auto flex items-baseline justify-between gap-2"><p className="font-mono text-sm font-semibold text-ink">{formatFcfa(listing.price)}<span className="ml-0.5 font-sans text-xs font-normal text-ink-soft">{formatPricePeriodSuffix(listing.price_period)}</span></p><p className="truncate text-xs text-ink-soft">{[listing.neighborhood, listing.city].filter(Boolean).join(", ")}{formatSurface(listing.surface_m2) && ` · ${formatSurface(listing.surface_m2)}`}</p></div>
        </div>
      </article>
    </Link>
  );
}
