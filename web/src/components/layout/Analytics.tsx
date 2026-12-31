"use client";

import { usePathname } from "next/navigation";
import { useEffect, useRef } from "react";
import { useSession } from "./SessionProvider";

const STORAGE_KEY = "immoafrica_visiteur";

type ClickKind = "whatsapp" | "phone" | "email" | "internal" | "external";

/** Jour au Cameroun, pour renouveler l'identifiant chaque jour. */
function today(): string {
  return new Intl.DateTimeFormat("en-CA", { timeZone: "Africa/Douala" }).format(new Date());
}

/**
 * Identifiant tiré au hasard, renouvelé chaque jour : il permet de compter
 * les visiteurs d'une journée sans pouvoir suivre une personne dans le temps.
 */
export function dailyVisitorId(storage: Pick<Storage, "getItem" | "setItem"> = window.localStorage): string {
  const day = today();
  try {
    const saved = JSON.parse(storage.getItem(STORAGE_KEY) ?? "null") as { id?: string; day?: string } | null;
    if (saved?.day === day && typeof saved.id === "string") return saved.id;
  } catch {
    // Valeur illisible : on en tire une nouvelle.
  }
  const id = crypto.randomUUID();
  try {
    storage.setItem(STORAGE_KEY, JSON.stringify({ id, day }));
  } catch {
    // Navigation privée : l'identifiant ne vit que le temps de la page.
  }
  return id;
}

/** Décrit un lien cliqué sans garder de donnée personnelle (numéros, messages pré-remplis). */
export function describeLink(anchor: HTMLAnchorElement, origin: string): { kind: ClickKind; target: string; label: string } {
  const href = anchor.getAttribute("href") ?? "";
  const label = (anchor.getAttribute("aria-label") || anchor.textContent || "").replace(/\s+/g, " ").trim().slice(0, 120) || "Lien";
  if (/^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(href)) return { kind: "whatsapp", target: "WhatsApp", label };
  if (href.startsWith("tel:")) return { kind: "phone", target: "Appel", label };
  if (href.startsWith("mailto:")) return { kind: "email", target: "Email", label };
  try {
    const url = new URL(href, origin);
    if (url.origin === origin) return { kind: "internal", target: `${url.pathname}${url.search}${url.hash}`, label };
    return { kind: "external", target: `${url.host}${url.pathname}`, label };
  } catch {
    return { kind: "external", target: href.slice(0, 255), label };
  }
}

function send(payload: Record<string, unknown>) {
  try {
    // text/plain : pas de requête préalable, et l'envoi continue si la page se ferme.
    void fetch("/api/v1/track", {
      method: "POST",
      body: JSON.stringify(payload),
      headers: { "Content-Type": "text/plain" },
      keepalive: true,
    }).catch(() => undefined);
  } catch {
    // Les statistiques ne doivent jamais gêner la visite.
  }
}

/**
 * Statistiques de visite maison (page Tableau de bord de l'administration) :
 * pages vues et liens cliqués. Les visites de l'équipe ne sont pas comptées.
 */
export function Analytics() {
  const pathname = usePathname();
  const { user, ready } = useSession();
  const skip = !ready || user?.role === "admin" || pathname.startsWith("/admin");
  const firstView = useRef(true);

  useEffect(() => {
    if (skip) return;
    const referrer = firstView.current ? document.referrer : "";
    firstView.current = false;
    send({
      type: "view",
      visitor: dailyVisitorId(),
      path: `${window.location.pathname}${window.location.search}`.slice(0, 500),
      referrer: referrer || null,
    });
  }, [pathname, skip]);

  useEffect(() => {
    if (skip) return;
    function onClick(event: MouseEvent) {
      const anchor = event.target instanceof Element ? event.target.closest("a[href]") : null;
      if (!(anchor instanceof HTMLAnchorElement)) return;
      send({
        type: "click",
        visitor: dailyVisitorId(),
        path: window.location.pathname,
        ...describeLink(anchor, window.location.origin),
      });
    }
    document.addEventListener("click", onClick, { capture: true });
    return () => document.removeEventListener("click", onClick, { capture: true });
  }, [skip]);

  return null;
}
