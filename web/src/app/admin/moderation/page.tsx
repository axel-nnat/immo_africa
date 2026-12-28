import type { Metadata } from "next";
import { ModerationQueue } from "@/components/admin/ModerationQueue";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Annonces à vérifier — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminModerationPage() {
  await requireUser("/admin/moderation", ["admin"]);
  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Annonces à vérifier</h1>
      <ModerationQueue />
    </main>
  );
}
