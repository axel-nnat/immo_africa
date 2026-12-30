"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useRef, useState, type MouseEvent } from "react";
import { LAUNCH_MODE } from "@/lib/launch";
import type { UserRole } from "@/lib/session/types";
import { useSession } from "./SessionProvider";

interface NavLink {
  href: string;
  label: string;
}

const SEARCH: NavLink = { href: "/recherche", label: "Rechercher" };
const MESSAGES: NavLink = { href: "/messages", label: "Messages" };
const PROFILE: NavLink = { href: "/profil", label: "Mon profil" };
const APPLICATIONS: NavLink = { href: "/mes-demandes", label: "Mes demandes" };
const PUBLISH: NavLink = { href: "/publier", label: "Publier une annonce" };

const PUBLISHER_NAV = {
  badge: "Espace propriétaire",
  links: [
    { href: "/mes-annonces", label: "Mes annonces" },
    { href: "/demandes-recues", label: "Demandes reçues" },
    { href: "/locations", label: "Locations" },
    MESSAGES,
    PROFILE,
  ],
  cta: { href: "/publier", label: "Publier" },
};

const NAV: Record<UserRole | "visitor", { badge?: string; links: NavLink[]; cta: NavLink }> = {
  // Pendant le lancement, les visiteurs n'ont pas de compte : ils nous confient leur bien ou nous écrivent.
  visitor: LAUNCH_MODE
    ? { links: [SEARCH], cta: { href: "/proposer-un-bien", label: "Proposer mon bien" } }
    : { links: [SEARCH, PUBLISH], cta: { href: "/connexion", label: "Se connecter" } },
  seeker: { badge: "Espace locataire", links: [SEARCH, APPLICATIONS, { href: "/mon-bail", label: "Mon bail" }, MESSAGES], cta: PROFILE },
  owner: PUBLISHER_NAV,
  agent: { ...PUBLISHER_NAV, badge: "Espace agent" },
  admin: {
    badge: "Administration",
    links: LAUNCH_MODE
      ? [
          { href: "/admin/contacts", label: "Demandes de contact" },
          { href: "/mes-annonces", label: "Annonces publiées" },
          { href: "/publier", label: "Publier" },
          { href: "/admin/moderation", label: "À valider" },
          PROFILE,
        ]
      : [
          { href: "/admin/moderation", label: "Annonces à vérifier" },
          { href: "/admin/identites", label: "Identités" },
          { href: "/admin/inspections", label: "Inspections" },
          PROFILE,
        ],
    cta: { href: "/", label: "Voir le site" },
  },
};

function Logo() {
  return (
    <svg aria-hidden="true" width="36" height="36" viewBox="0 0 64 64">
      <rect width="64" height="64" rx="14" fill="#174b3b" />
      <path d="M12 31 32 14l20 17v20H37V37H27v14H12z" fill="#f7f4ed" />
      <circle cx="46" cy="20" r="6" fill="#d77852" />
    </svg>
  );
}

// Accès discret à l'espace équipe : 5 touches rapides sur le logo.
const STAFF_TAPS = 5;
const STAFF_TAP_WINDOW_MS = 3000;

export function SiteHeader() {
  const pathname = usePathname();
  const router = useRouter();
  const { user, ready } = useSession();
  const taps = useRef<number[]>([]);

  function onLogoClick(event: MouseEvent<HTMLAnchorElement>) {
    const now = Date.now();
    const recent = taps.current.filter((time) => now - time < STAFF_TAP_WINDOW_MS);
    recent.push(now);
    taps.current = recent;
    // Après la première touche, on reste sur place pour pouvoir compter les suivantes.
    if (recent.length > 1) event.preventDefault();
    if (recent.length >= STAFF_TAPS) {
      taps.current = [];
      router.push(user?.role === "admin" ? "/admin/contacts" : "/admin/connexion");
    }
  }
  const [openOn, setOpenOn] = useState<string | null>(null);
  // Le menu se referme de lui-même dès que l'adresse change.
  const open = openOn === pathname;
  const nav = NAV[user ? (user.role ?? "seeker") : "visitor"];

  const link = ({ href, label }: NavLink) => {
    const active = pathname === href;
    return (
      <Link
        key={href}
        href={href}
        aria-current={active ? "page" : undefined}
        className={`inline-flex min-h-[46px] items-center border-b-[3px] text-[15px] hover:text-forest ${
          active ? "border-forest font-bold" : "border-transparent font-medium"
        }`}
      >
        {label}
      </Link>
    );
  };

  return (
    <header className="border-b border-hairline bg-surface">
      <div className="mx-auto flex max-w-[1160px] flex-wrap items-center justify-between gap-x-7 gap-y-1 px-4 py-3 sm:px-6">
        <span className="inline-flex items-center gap-5">
          <Link href="/" onClick={onLogoClick} className="inline-flex min-h-[46px] items-center gap-2.5 font-serif text-[21px] font-semibold">
            <Logo />
            ImmoAfrica
          </Link>
          {nav.badge && (
            <span className="hidden rounded-full bg-sand px-3 py-1 text-[13px] font-semibold text-sand-ink sm:inline lg:hidden xl:inline">
              {nav.badge}
            </span>
          )}
        </span>
        <button
          type="button"
          className="btn btn-secondary lg:hidden"
          aria-expanded={open}
          aria-controls="navigation-principale"
          onClick={() => setOpenOn(open ? null : pathname)}
        >
          {open ? "Fermer" : "Menu"}
        </button>
        <nav
          id="navigation-principale"
          aria-label="Navigation principale"
          className={`${open ? "flex" : "hidden"} w-full flex-col items-start gap-1 pb-3 lg:flex lg:w-auto lg:flex-row lg:items-center lg:gap-x-5 lg:pb-0 ${
            ready ? "" : "lg:invisible"
          }`}
        >
          {nav.links.map(link)}
          <Link href={nav.cta.href} className="btn btn-primary">
            {nav.cta.label}
          </Link>
        </nav>
      </div>
    </header>
  );
}
