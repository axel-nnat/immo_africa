import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { PublishForm } from "@/components/publish/PublishForm";
import { Notice } from "@/components/primitives";
import { mapOwnerListing } from "@/lib/api/ownerListings";
import { apiFetch, requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Modifier une annonce — ImmoAfrica" };

export default async function EditListingPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  const { user, token } = await requireUser(`/publier/${id}`, PUBLISHER_ROLES);

  const response = await apiFetch(`/listings/${id}`, token);
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error(`Annonce indisponible (HTTP ${response.status}).`);
  const listing = mapOwnerListing(((await response.json()) as { data: unknown }).data);
  if (listing.owner_id !== user.id || listing.status === "archived") notFound();

  return (
    <main className="mx-auto flex w-full max-w-[860px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Modifier mon annonce</h1>
      {listing.status === "published" && (
        <Notice tone="warning">
          Cette annonce est en ligne. Dès que vous enregistrez un changement, elle quitte les résultats le temps d’une
          nouvelle vérification.
        </Notice>
      )}
      {listing.moderation_message && <Notice tone="error">Message de l’équipe : « {listing.moderation_message} »</Notice>}
      <PublishForm listing={listing} />
    </main>
  );
}
