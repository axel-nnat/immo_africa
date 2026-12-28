import type { Metadata } from "next";
import Link from "next/link";
import { Pagination, parsePage } from "@/components/Pagination";
import { Badge, IndiceChip, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import type { InspectionListing } from "@/lib/api/admin";
import { loadData } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Inspections — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminInspectionsPage({ searchParams }: { searchParams: Promise<{ page?: string | string[] }> }) {
  const { token } = await requireUser("/admin/inspections", ["admin"]);
  const page = parsePage((await searchParams).page);
  const result = await loadData<{ listings: InspectionListing[]; last_page: number }>(`/admin/inspections?page=${page}`, token);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Inspections</h1>
        <p className="text-ink-soft">Les biens que personne n’a encore visités passent en premier.</p>
      </div>
      {!result && <Notice tone="error">Cette liste ne s’affiche pas pour le moment. Rechargez la page dans quelques instants.</Notice>}
      {result?.listings.length === 0 && <p>Aucune annonce en ligne pour le moment.</p>}
      <ul className="flex flex-col gap-4">
        {result?.listings.map((listing) => (
          <li key={listing.id} className="card flex flex-wrap items-center gap-4 p-5">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={listing.photo_url ?? NO_PHOTO_URL} alt="" className="h-[72px] w-24 rounded-[10px] object-cover" />
            <div className="flex min-w-0 flex-[1_1_240px] flex-col gap-1">
              <h2 className="font-serif text-lg font-semibold leading-tight">{listing.title}</h2>
              <span className="text-[15px] text-ink-soft">
                {[listing.landmark, listing.neighborhood, listing.city].filter(Boolean).join(", ")}
              </span>
            </div>
            {listing.indice_immoafrica === null ? (
              <Badge tone="bg-ocre-tint text-ocre-ink">Pas encore visité</Badge>
            ) : (
              <IndiceChip value={Number(listing.indice_immoafrica)} />
            )}
            <Link href={`/admin/inspections/${listing.id}`} className="btn btn-secondary">
              {listing.indice_immoafrica === null ? "Noter" : "Refaire l’inspection"}
              <span className="sr-only"> : {listing.title}</span>
            </Link>
          </li>
        ))}
      </ul>
      {result && <Pagination path="/admin/inspections" page={page} lastPage={result.last_page} />}
    </main>
  );
}
