import { Rotate3d } from "lucide-react";
import Link from "next/link";
import { FavoriteButton } from "@/components/listings/FavoriteButton";
import { shortFacts } from "@/lib/details";
import type { ListingSearchResult } from "@/lib/types";
import { formatFcfa, formatPricePeriodSuffix, formatSurface } from "@/lib/format";
import { Badge, BoostedBadge, IndiceChip, UsageBadge } from "@/components/primitives";
import { LAUNCH_MODE } from "@/lib/launch";
import { PinIcon } from "./PinIcon";

export const NO_PHOTO_URL = "/illustrations/sans-photo.svg";

const LAYOUTS = {
  /** Résultats de recherche : image à gauche dès qu'il y a la place. */
  row: { article: "flex-col sm:flex-row", image: "aspect-[4/3] w-full sm:aspect-auto sm:min-h-[170px] sm:w-[38%] sm:max-w-[250px]" },
  /** Accueil : image au-dessus. */
  tile: { article: "h-full flex-col", image: "aspect-[4/3] w-full" },
  /** Bulle de la carte. */
  compact: { article: "flex-col", image: "aspect-[16/9] w-full" },
} as const;

export function ListingCard({ listing, layout = "row" }: { listing: ListingSearchResult; layout?: keyof typeof LAYOUTS }) {
  const place = [listing.neighborhood, listing.city].filter(Boolean).join(", ");
  const surface = formatSurface(listing.surface_m2);
  const style = LAYOUTS[layout];
  const facts = [...shortFacts(listing.bedrooms, listing.furnished), surface].filter(Boolean);

  return (
    <div className="relative h-full">
      <Link href={`/annonce/${listing.id}`} aria-label={`Voir l'annonce ${listing.title ?? "sans titre"}`} className="block h-full rounded-[14px]">
        <article className={`card flex overflow-hidden transition-colors hover:border-forest ${style.article}`}>
          <div className={`relative shrink-0 overflow-hidden bg-hairline ${style.image}`}>
            {/* Les variantes sont déjà redimensionnées par l'API et mises en cache hors ligne. */}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={listing.thumbnail_url ?? NO_PHOTO_URL} alt="" loading="lazy" className="absolute inset-0 h-full w-full object-cover" />
            {!listing.thumbnail_url && (
              <span className="absolute bottom-2 left-2 rounded-md bg-white/90 px-2 py-0.5 text-xs font-medium text-ink-soft">
                Pas encore de photo
              </span>
            )}
            {/* Notre point fort : la visite 360°, signalée sur la photo. */}
            {listing.has_tour && (
              <span className="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-forest-deep/90 px-2.5 py-1 text-xs font-semibold text-white shadow backdrop-blur">
                <Rotate3d aria-hidden="true" size={14} />
                Visite 360°
              </span>
            )}
          </div>
          <div className="flex min-w-0 flex-1 flex-col gap-2 p-[18px]">
            <div className="flex flex-wrap gap-1.5">
              <UsageBadge usageClass={listing.usage_class} />
              {!LAUNCH_MODE && <IndiceChip value={listing.indice_immoafrica} />}
              {listing.is_boosted && <BoostedBadge />}
              {listing.is_new && <Badge tone="bg-forest-tint text-forest-ink">Nouveau</Badge>}
              {listing.price_lowered && <Badge tone="bg-terracotta-tint text-terracotta-ink">Prix en baisse</Badge>}
            </div>
            <h3 className="font-serif text-xl font-semibold leading-tight">{listing.title ?? "Annonce sans titre"}</h3>
            {listing.landmark && (
              <p className="flex items-center gap-1.5 text-[15px]">
                <PinIcon />
                {listing.landmark}
              </p>
            )}
            <p className="text-[15px] text-ink-soft">{place}</p>
            {facts.length > 0 && <p className="text-[15px] font-medium">{facts.join(" · ")}</p>}
            <p className="font-mono text-lg font-semibold">
              {formatFcfa(listing.price)}
              <span className="ml-1 font-sans text-sm font-normal text-ink-soft">{formatPricePeriodSuffix(listing.price_period)}</span>
            </p>
          </div>
        </article>
      </Link>
      {/* En dehors du lien : un bouton ne peut pas être dans un lien. */}
      <FavoriteButton
        listingId={listing.id}
        className="absolute right-2 top-2 grid h-10 w-10 place-items-center rounded-full bg-white/90 text-ink shadow transition hover:scale-105 hover:bg-white"
      />
    </div>
  );
}
