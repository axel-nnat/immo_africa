import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { PanoramaManager } from "@/components/tour/PanoramaManager";
import { mapOwnerListing } from "@/lib/api/ownerListings";
import { LAUNCH_MODE } from "@/lib/launch";
import { apiFetch, requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = {
  title: "Visite 360° — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function TourPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  const { user, token } = await requireUser(`/mes-annonces/${id}/visite-360`, PUBLISHER_ROLES);

  const response = await apiFetch(`/listings/${id}`, token);
  if (response.status === 404 || response.status === 403) notFound();
  if (!response.ok) throw new Error(`Annonce indisponible (HTTP ${response.status}).`);
  const listing = mapOwnerListing(((await response.json()) as { data: unknown }).data);
  const isTeam = LAUNCH_MODE && user.role === "admin";
  if (listing.owner_id !== user.id && !isTeam) notFound();

  return (
    <main className="mx-auto flex w-full max-w-[960px] flex-col gap-6 px-4 pb-18 pt-6 sm:px-6">
      <Link href="/mes-annonces" className="link inline-flex min-h-11 w-fit items-center">
        Retour aux annonces
      </Link>
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Visite 360°</h1>
        <p className="text-ink-soft">
          {listing.title ?? "Annonce"} · Les visiteurs explorent chaque pièce comme s’ils y étaient, et passent d’une pièce à l’autre.
        </p>
      </div>
      <details className="card p-5 text-[15px]">
        <summary className="cursor-pointer font-semibold">Comment prendre une photo 360° ?</summary>
        <ul className="mt-3 flex list-disc flex-col gap-1.5 pl-5 text-ink-soft">
          <li>Avec une caméra 360° (Insta360, Ricoh Theta…) : une seule photo par pièce, la meilleure qualité.</li>
          <li>
            Avec un téléphone : une application de photo 360° (« photo sphère ») vous fait tourner sur vous-même et assemble les photos.
          </li>
          <li>Placez-vous au milieu de la pièce, à hauteur des yeux, lumières allumées, sans personne qui bouge.</li>
          <li>La photo doit être deux fois plus large que haute (par exemple 6 000 × 3 000 pixels).</li>
        </ul>
      </details>
      <PanoramaManager listingId={listing.id} initial={listing.panoramas ?? []} />
    </main>
  );
}
