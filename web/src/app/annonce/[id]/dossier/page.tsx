import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ApplicationForm } from "@/components/applications/ApplicationForm";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { getListing, ListingApiError } from "@/lib/api/listings";
import { formatFcfa } from "@/lib/format";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Déposer mon dossier — ImmoAfrica" };

export default async function ApplyPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  await requireUser(`/annonce/${id}/dossier`, ["seeker"]);

  const listing = await getListing(Number(id)).catch((error: unknown) => {
    if (error instanceof ListingApiError && error.kind === "not_found") notFound();
    throw error;
  });
  // Un dossier de location ne concerne que les biens loués au mois.
  if (listing.price_period !== "month") notFound();
  const title = listing.title ?? "Annonce sans titre";

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-5 px-4 pb-18 pt-6 sm:px-6">
      <Link href={`/annonce/${id}`} className="link inline-flex min-h-11 w-fit items-center">
        Retour à l’annonce
      </Link>
      <h1 className="title-page">Déposer mon dossier</h1>
      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
        <ApplicationForm listing={{ id: listing.id, title, owner_id: listing.owner_id ?? null, price: listing.price }} />
        <section aria-label="Le bien concerné" className="card flex flex-col gap-3 overflow-hidden">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={listing.photo_urls[0] ?? NO_PHOTO_URL} alt="" className="h-[170px] w-full object-cover" />
          <div className="flex flex-col gap-3 px-6 pb-6">
            <div>
              <strong className="block font-serif text-lg leading-tight">{title}</strong>
              <span className="text-[15px] text-ink-soft">{[listing.neighborhood, listing.city].filter(Boolean).join(", ")}</span>
            </div>
            <dl className="flex flex-col gap-2 text-[15px]">
              <div className="flex justify-between gap-3">
                <dt className="text-ink-soft">Loyer</dt>
                <dd className="font-mono font-semibold">{formatFcfa(listing.price)}</dd>
              </div>
              {listing.charges !== null && listing.charges > 0 && (
                <div className="flex justify-between gap-3">
                  <dt className="text-ink-soft">Charges</dt>
                  <dd className="font-mono font-semibold">{formatFcfa(listing.charges)}</dd>
                </div>
              )}
            </dl>
          </div>
        </section>
      </div>
    </main>
  );
}
