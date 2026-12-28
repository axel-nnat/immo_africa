import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { InspectionForm } from "@/components/admin/InspectionForm";
import { Notice } from "@/components/primitives";
import type { InspectionCategory } from "@/lib/api/admin";
import { getListing, ListingApiError } from "@/lib/api/listings";
import { loadData } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Inspection — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminInspectionPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[1-9]\d*$/.test(id)) notFound();
  const { token } = await requireUser(`/admin/inspections/${id}`, ["admin"]);
  const [listing, categories] = await Promise.all([
    getListing(Number(id)).catch((error: unknown) => {
      if (error instanceof ListingApiError && error.kind === "not_found") notFound();
      throw error;
    }),
    loadData<InspectionCategory[]>("/admin/inspection-criteria", token),
  ]);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-6 sm:px-6">
      <Link href="/admin/inspections" className="link inline-flex min-h-11 w-fit items-center">
        Retour aux inspections
      </Link>
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Inspection</h1>
        <p className="text-ink-soft">Notez chaque point après la visite. L’indice se calcule tout seul selon le poids de chaque rubrique.</p>
      </div>
      {categories ? (
        <InspectionForm
          listing={{
            id: listing.id,
            title: listing.title ?? "Annonce",
            place: [listing.neighborhood, listing.city].filter(Boolean).join(", "),
            photo_url: listing.photo_urls[0] ?? null,
            indice: listing.indice_immoafrica,
          }}
          categories={categories}
        />
      ) : (
        <Notice tone="error">La grille ne s’affiche pas pour le moment. Rechargez la page.</Notice>
      )}
    </main>
  );
}
