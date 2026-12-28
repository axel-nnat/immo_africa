import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { ListingDetailView } from "@/components/listings/ListingDetailView";
import { getBlockedRanges, getInspection, getListing, ListingApiError } from "@/lib/api/listings";
import { isBookable } from "@/lib/booking";
import { CacheListingView } from "@/lib/offline/CacheListingView";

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
    return {
      title: `${listing.title ?? "Annonce"} — ImmoAfrica`,
      description: listing.description?.slice(0, 160) ?? "Découvrez cette annonce sur ImmoAfrica.",
    };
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
  try {
    [detail, inspection] = await Promise.all([getListing(id), getInspection(id)]);
  } catch (error) {
    if (error instanceof ListingApiError && error.kind === "not_found") notFound();
    return (
      <main className="mx-auto flex w-full max-w-3xl flex-1 flex-col items-center justify-center gap-3 px-4 py-16 text-center">
        <h1 className="font-serif text-2xl font-medium text-ink">Annonce temporairement indisponible</h1>
        <p className="text-sm text-ink-soft">Le service ne répond pas pour le moment. Réessayez dans quelques instants.</p>
      </main>
    );
  }

  const blockedRanges = isBookable(detail) ? await getBlockedRanges(id) : null;

  return (
    <>
      <CacheListingView detail={detail} inspection={inspection} />
      <ListingDetailView detail={detail} inspection={inspection} blockedRanges={blockedRanges} />
    </>
  );
}
