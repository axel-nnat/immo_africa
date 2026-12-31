"use client";

import { BellRing } from "lucide-react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { useState } from "react";
import { useSession } from "@/components/layout/SessionProvider";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { LAUNCH_MODE } from "@/lib/launch";
import { useContact } from "@/components/layout/SiteSettingsProvider";
import { criteriaFromParams, describeCriteria } from "@/lib/savedSearch";

/** Enregistre la recherche affichée comme alerte ; l'API demande au moins un usage. */
export function SaveSearch() {
  const params = useSearchParams();
  const { user, ready } = useSession();
  const [busy, setBusy] = useState(false);
  const [result, setResult] = useState<{ search: string; saved: boolean; message?: string } | null>(null);
  const criteria = criteriaFromParams(params);
  const search = params.toString();
  const contact = useContact();

  if (LAUNCH_MODE) {
    if (!criteria.usage_class) return null;
    // Pendant le lancement, pas de compte visiteur : la demande part sur WhatsApp.
    const described = describeCriteria(criteria);
    const whatsapp = contact.whatsappLink(
      `Bonjour ImmoAfrica, prévenez-moi quand une nouvelle annonce correspond à ma recherche${described ? ` : ${described}` : ""}.`,
    );
    if (!whatsapp) return null;
    return (
      <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-secondary self-start">
        <BellRing aria-hidden="true" size={18} />
        Me prévenir des nouvelles annonces
      </a>
    );
  }
  if (!ready || !criteria.usage_class || (user && user.role !== "seeker")) return null;
  // Le résultat ne vaut que pour la recherche qui l'a produit.
  const current = result?.search === search ? result : null;
  if (current?.saved) {
    return (
      <Notice tone="success">
        Alerte créée.{" "}
        <Link href="/mes-demandes?onglet=alertes" className="underline underline-offset-4">
          Voir mes alertes
        </Link>
      </Notice>
    );
  }
  if (!user) {
    return (
      <Link href={`/connexion?next=${encodeURIComponent(`/recherche?${search}`)}`} className="btn btn-secondary self-start">
        Me prévenir des nouvelles annonces
      </Link>
    );
  }

  async function save() {
    setBusy(true);
    try {
      await apiRequest("/saved-searches", "POST", { ...criteria, name: describeCriteria(criteria).slice(0, 100) });
      setResult({ search, saved: true });
    } catch (cause) {
      setResult({ search, saved: false, message: cause instanceof Error ? cause.message : "L’alerte n’a pas été créée. Réessayez." });
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col items-start gap-3">
      <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void save()}>
        Me prévenir des nouvelles annonces
      </button>
      {current?.message && <Notice tone="error">{current.message}</Notice>}
    </div>
  );
}
