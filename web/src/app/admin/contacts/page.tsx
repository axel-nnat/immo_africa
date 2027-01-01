import type { Metadata } from "next";
import { ContactRequestList } from "@/components/admin/ContactRequestList";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Demandes de contact — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminContactsPage() {
  await requireUser("/admin/contacts", ["admin"]);
  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Demandes de contact</h1>
        <p className="text-ink-soft">Les visiteurs qui ont laissé leur numéro. Rappelez-les, puis suivez chaque client jusqu’à la location.</p>
      </div>
      <ContactRequestList />
    </main>
  );
}
