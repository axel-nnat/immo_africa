import type { Metadata } from "next";
import { OwnerContacts } from "@/components/admin/OwnerContacts";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Propriétaires — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function OwnersPage() {
  await requireUser("/admin/proprietaires", ["admin"]);
  return (
    <main className="mx-auto flex w-full max-w-[960px] flex-col gap-6 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Propriétaires</h1>
        <p className="text-ink-soft">Les personnes qui vous confient leurs biens. Reliez chaque annonce à sa fiche en la publiant.</p>
      </div>
      <OwnerContacts />
    </main>
  );
}
