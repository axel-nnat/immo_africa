import type { Metadata } from "next";
import { Inbox, PlusCircle, Settings, ShieldCheck } from "lucide-react";
import Link from "next/link";
import { StatsDashboard } from "@/components/admin/StatsDashboard";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = {
  title: "Tableau de bord — ImmoAfrica",
  robots: { index: false, follow: false },
};

const SHORTCUTS = [
  { href: "/admin/contacts", label: "Demandes de contact", Icon: Inbox },
  { href: "/publier", label: "Publier une annonce", Icon: PlusCircle },
  { href: "/admin/moderation", label: "Annonces à valider", Icon: ShieldCheck },
  { href: "/admin/reglages", label: "Réglages et équipe", Icon: Settings },
];

export default async function AdminHomePage() {
  const { user } = await requireUser("/admin", ["admin"]);
  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Bonjour{user.name ? ` ${user.name.split(" ")[0]}` : ""}</h1>
        <p className="text-ink-soft">Ce qui se passe sur le site : visites, clics et demandes.</p>
      </div>
      <nav aria-label="Raccourcis" className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {SHORTCUTS.map(({ href, label, Icon }) => (
          <Link key={href} href={href} className="card flex items-center gap-3 p-4 font-semibold transition-colors hover:border-forest hover:text-forest">
            <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-forest-tint text-forest">
              <Icon aria-hidden="true" size={19} />
            </span>
            {label}
          </Link>
        ))}
      </nav>
      <StatsDashboard />
    </main>
  );
}
