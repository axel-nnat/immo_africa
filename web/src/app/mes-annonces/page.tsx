import type { Metadata } from "next";
import Link from "next/link";
import { Pagination, parsePage } from "@/components/Pagination";
import { MyListings } from "@/components/publish/MyListings";
import { Notice } from "@/components/primitives";
import { mapOwnerListing, type OwnerListing } from "@/lib/api/ownerListings";
import { apiFetch, requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Mes annonces — ImmoAfrica" };

async function loadPage(token: string, page: number): Promise<{ listings: OwnerListing[]; lastPage: number } | null> {
  try {
    const response = await apiFetch(`/listings/mine?page=${page}`, token);
    if (!response.ok) return null;
    const body = (await response.json()) as { data: { data: unknown[]; last_page: number } };
    return { listings: body.data.data.map(mapOwnerListing), lastPage: body.data.last_page };
  } catch {
    return null;
  }
}

export default async function MyListingsPage({ searchParams }: { searchParams: Promise<{ page?: string | string[] }> }) {
  const { token } = await requireUser("/mes-annonces", PUBLISHER_ROLES);
  const { page: rawPage } = await searchParams;
  const page = parsePage(rawPage);
  const result = await loadPage(token, page);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <h1 className="title-page">Mes annonces</h1>
        <Link href="/publier" className="btn btn-primary">
          Publier une annonce
        </Link>
      </div>
      {result ? (
        <MyListings listings={result.listings} />
      ) : (
        <Notice tone="error">Vos annonces ne s’affichent pas pour le moment. Rechargez la page dans quelques instants.</Notice>
      )}
      {result && <Pagination path="/mes-annonces" page={page} lastPage={result.lastPage} />}
    </main>
  );
}
