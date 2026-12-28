import type { Metadata } from "next";
import { IdentityQueue } from "@/components/admin/IdentityQueue";
import { Notice } from "@/components/primitives";
import type { PendingIdentity } from "@/lib/api/admin";
import { loadData } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Identités à vérifier — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminIdentitiesPage() {
  const { token } = await requireUser("/admin/identites", ["admin"]);
  const queue = await loadData<{ total: number; identities: PendingIdentity[] }>("/admin/identities", token);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Identités à vérifier</h1>
        <p className="max-w-[70ch] text-ink-soft">
          Comparez les deux faces de la CNI avec le profil. La mention « Identité confirmée » n’apparaît qu’après votre accord.
        </p>
      </div>
      {queue ? (
        <>
          {queue.total > queue.identities.length && (
            <p>
              {queue.identities.length} dossiers affichés sur {queue.total}, du plus ancien au plus récent.
            </p>
          )}
          <IdentityQueue initial={queue.identities} />
        </>
      ) : (
        <Notice tone="error">Cette liste ne s’affiche pas pour le moment. Rechargez la page dans quelques instants.</Notice>
      )}
    </main>
  );
}
