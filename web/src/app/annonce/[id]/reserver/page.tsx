import type { Metadata } from "next";
import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { AmountList } from "@/components/AmountList";
import { BookingForm } from "@/components/bookings/BookingForm";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { getBlockedRanges, getListing, ListingApiError } from "@/lib/api/listings";
import { daysBetween, isBookable, SEEKER_FEE_PERCENT, stayError, stayPrice, todayInDouala } from "@/lib/booking";
import { formatDate, formatFcfa } from "@/lib/format";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Réserver — ImmoAfrica" };

const DAY = /^\d{4}-\d{2}-\d{2}$/;

export default async function BookingPage({
  params,
  searchParams,
}: {
  params: Promise<{ id: string }>;
  searchParams: Promise<Record<string, string | string[] | undefined>>;
}) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  const query = await searchParams;
  const start = String(query.arrivee ?? "");
  const end = String(query.depart ?? "");
  const listingPath = `/annonce/${id}`;
  if (!DAY.test(start) || !DAY.test(end)) redirect(listingPath);
  const { user } = await requireUser(`${listingPath}/reserver?arrivee=${start}&depart=${end}`, ["seeker"]);

  const listing = await getListing(Number(id)).catch((error: unknown) => {
    if (error instanceof ListingApiError && error.kind === "not_found") notFound();
    throw error;
  });
  if (!isBookable(listing) || listing.price === null) notFound();
  // Dates devenues impossibles depuis le choix : retour au calendrier, à jour.
  if (stayError(start, end, (await getBlockedRanges(listing.id)) ?? [], todayInDouala())) redirect(listingPath);

  const days = daysBetween(start, end);
  const quote = stayPrice(listing.price, days);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-5 px-4 pb-18 pt-6 sm:px-6">
      <Link href={listingPath} className="link inline-flex min-h-11 w-fit items-center">
        Changer les dates
      </Link>
      <h1 className="title-page">Réserver</h1>
      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
        <BookingForm
          listing={{ id: listing.id, owner_id: listing.owner_id ?? null, owner_name: listing.owner?.display_name ?? "Le propriétaire" }}
          start={start}
          end={end}
          total={quote.total}
          phone={user.phone}
        />
        <section aria-label="Votre réservation" className="card flex flex-col gap-3 overflow-hidden">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={listing.photo_urls[0] ?? NO_PHOTO_URL} alt="" className="h-[170px] w-full object-cover" />
          <div className="flex flex-col gap-4 px-6 pb-6">
            <div>
              <strong className="block font-serif text-lg leading-tight">{listing.title}</strong>
              <span className="text-[15px] text-ink-soft">{[listing.neighborhood, listing.city].filter(Boolean).join(", ")}</span>
            </div>
            <AmountList
              lines={[
                ["Arrivée", formatDate(start)],
                ["Départ", formatDate(end)],
                [`${formatFcfa(listing.price)} × ${days} jour${days > 1 ? "s" : ""}`, quote.subtotal],
                [`Frais de service (${SEEKER_FEE_PERCENT} %)`, quote.fee],
              ]}
              total={["Total", quote.total]}
            />
          </div>
        </section>
      </div>
    </main>
  );
}
