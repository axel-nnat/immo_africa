import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ListingDetailView } from "@/components/listings/ListingDetailView";
import { getBlockedRanges, getInspection, getListing, getSimilarListings, ListingApiError } from "@/lib/api/listings";
import { shortFacts } from "@/lib/details";
import { isBookable } from "@/lib/booking";
import { CacheListingView } from "@/lib/offline/CacheListingView";
import { formatFcfa, formatPricePeriodSuffix, formatSurface } from "@/lib/format";
import { excerpt, pageMetadata } from "@/lib/seo";

interface ListingPageProps {
  params: Promise<{ id: string }>;
}

function parseListingId(value: string): number | null {
  if (!/^[1-9]\d*$/.test(value)) return null;
  const id = Number(value);
  return Number.isSafeInteger(id) ? id : null;
}

export async function generateMetadata({ params }: ListingPageProps): Promise<Metadata> {
  const { id: rawId } = await params;
  const id = parseListingId(rawId);
  if (id === null) return { title: "Annonce introuvable — ImmoAfrica" };

  try {
    const listing = await getListing(id);
    const title = listing.title ?? "Annonce";
    const price = listing.price !== null ? `${formatFcfa(listing.price)}${formatPricePeriodSuffix(listing.price_period)}` : null;
    const place = [listing.neighborhood, listing.city].filter(Boolean).join(", ");
    const facts = [
      listing.has_tour ? "Visite 360°" : null,
      place,
      ...shortFacts(listing.details?.bedrooms, listing.details?.furnished),
      formatSurface(listing.surface_m2),
      price,
    ]
      .filter(Boolean)
      .join(" · ");
    const description = excerpt(
      [facts, listing.landmark ? `Repère : ${listing.landmark}.` : "", listing.description ?? ""].filter(Boolean).join(". ").replace(/\.\./g, "."),
      200,
    );
    const photo = listing.photo_urls.find((url) => /^https?:\/\//.test(url));
    return pageMetadata({
      title: price ? `${title} — ${price}` : title,
      description: description || "Découvrez cette annonce vérifiée sur ImmoAfrica.",
      path: `/annonce/${id}`,
      image: photo ? { url: photo, alt: title } : null,
    });
  } catch (error) {
    if (error instanceof ListingApiError && error.kind === "not_found") {
      return { title: "Annonce introuvable — ImmoAfrica" };
    }
    return { title: "Annonce — ImmoAfrica" };
  }
}

export default async function ListingPage({ params }: ListingPageProps) {
  const { id: rawId } = await params;
  const id = parseListingId(rawId);
  if (id === null) notFound();

  let detail;
  let inspection;
  let similar;
  try {
    [detail, inspection, similar] = await Promise.all([getListing(id), getInspection(id), getSimilarListings(id)]);
  } catch (error) {
    if (error instanceof ListingApiError && error.kind === "not_found") notFound();
    return (
      <main className="mx-auto flex w-full max-w-3xl flex-1 flex-col items-center justify-center gap-3 px-4 py-16 text-center">
        <h1 className="font-serif text-2xl font-medium text-ink">Annonce temporairement indisponible</h1>
        <p className="text-sm text-ink-soft">Elle ne peut pas s’afficher pour le moment. Réessayez dans quelques instants.</p>
      </main>
    );
  }

  const blockedRanges = isBookable(detail) ? await getBlockedRanges(id) : null;

  return (
    <>
      <CacheListingView detail={detail} inspection={inspection} />
      <ListingDetailView detail={detail} inspection={inspection} blockedRanges={blockedRanges} similar={similar} />
    </>
  );
}
