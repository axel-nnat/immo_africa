import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { BoostForm } from "@/components/publish/BoostForm";
import { mapOwnerListing } from "@/lib/api/ownerListings";
import { apiFetch, requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Mettre en avant — ImmoAfrica" };

export default async function BoostPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  const { user, token } = await requireUser(`/mes-annonces/${id}/mettre-en-avant`, PUBLISHER_ROLES);

  const response = await apiFetch(`/listings/${id}`, token);
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error(`Annonce indisponible (HTTP ${response.status}).`);
  const listing = mapOwnerListing(((await response.json()) as { data: unknown }).data);
  if (listing.owner_id !== user.id || listing.status !== "published") notFound();

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-6 sm:px-6">
      <Link href="/mes-annonces" className="link inline-flex min-h-11 w-fit items-center">
        Retour à mes annonces
      </Link>
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Mettre en avant</h1>
        <p className="max-w-[70ch] text-ink-soft">
          Votre annonce remonte dans les résultats avec la mention « En avant ». Le paiement se fait une seule fois, sans renouvellement
          automatique.
        </p>
      </div>
      <BoostForm
        listing={{
          id: listing.id,
          title: listing.title ?? "Annonce",
          place: [listing.neighborhood, listing.city].filter(Boolean).join(", "),
          photo_url: listing.photo_urls[0] ?? null,
          city: listing.city,
        }}
      />
    </main>
  );
}
