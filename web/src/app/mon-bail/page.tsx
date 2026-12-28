import type { Metadata } from "next";
import Link from "next/link";
import { TenantLease } from "@/components/leases/TenantLease";
import { Pagination, parsePage } from "@/components/Pagination";
import { Notice } from "@/components/primitives";
import type { Lease } from "@/lib/api/leases";
import { todayInDouala } from "@/lib/booking";
import { loadList } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Mon bail — ImmoAfrica" };

export default async function MyLeasePage({ searchParams }: { searchParams: Promise<{ page?: string | string[] }> }) {
  const { token } = await requireUser("/mon-bail", ["seeker"]);
  const page = parsePage((await searchParams).page);
  const result = await loadList<Lease>("/leases", token, page);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Mon bail</h1>
      {!result && <Notice tone="error">Votre bail ne s’affiche pas pour le moment. Rechargez la page dans quelques instants.</Notice>}
      {result?.items.length === 0 && (
        <div className="card flex flex-col items-start gap-3 p-6">
          <h2 className="title-section">Pas encore de bail</h2>
          <p className="text-ink-soft">Votre bail apparaît ici dès que vous le signez, après l’accord du propriétaire sur votre dossier.</p>
          <Link href="/mes-demandes" className="btn btn-primary">
            Voir mes demandes
          </Link>
        </div>
      )}
      <div className="flex flex-col gap-12">
        {result?.items.map((lease) => (
          <TenantLease key={lease.id} lease={lease} today={todayInDouala()} />
        ))}
      </div>
      {result && <Pagination path="/mon-bail" page={page} lastPage={result.lastPage} />}
    </main>
  );
}
