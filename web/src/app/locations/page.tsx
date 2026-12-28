import type { Metadata } from "next";
import Link from "next/link";
import { LandlordLease } from "@/components/leases/LandlordLease";
import { RentsTable } from "@/components/leases/RentsTable";
import { Pagination, parsePage } from "@/components/Pagination";
import { Notice } from "@/components/primitives";
import type { Lease } from "@/lib/api/leases";
import { todayInDouala } from "@/lib/booking";
import { loadList } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Locations — ImmoAfrica" };

export default async function LeasesPage({ searchParams }: { searchParams: Promise<{ page?: string | string[] }> }) {
  const { token } = await requireUser("/locations", PUBLISHER_ROLES);
  const page = parsePage((await searchParams).page);
  const result = await loadList<Lease>("/leases", token, page);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Locations en cours</h1>
      {!result && <Notice tone="error">Vos locations ne s’affichent pas pour le moment. Rechargez la page dans quelques instants.</Notice>}
      {result?.items.length === 0 && (
        <div className="card flex flex-col items-start gap-3 p-6">
          <h2 className="title-section">Aucune location pour le moment</h2>
          <p className="text-ink-soft">Une location apparaît ici quand un candidat accepté signe son bail.</p>
          <Link href="/demandes-recues" className="btn btn-primary">
            Voir les demandes reçues
          </Link>
        </div>
      )}
      {result && result.items.length > 0 && (
        <>
          <RentsTable leases={result.items} today={todayInDouala()} />
          <ul className="flex flex-col gap-6">
            {result.items.map((lease) => (
              <LandlordLease key={lease.id} lease={lease} />
            ))}
          </ul>
        </>
      )}
      {result && <Pagination path="/locations" page={page} lastPage={result.lastPage} />}
    </main>
  );
}
