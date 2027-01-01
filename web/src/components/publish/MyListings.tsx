"use client";

import { Copy, Eye, KeyRound, MoreHorizontal, Phone, Rotate3d, Sparkles, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useSession } from "@/components/layout/SessionProvider";
import { LAUNCH_MODE } from "@/lib/launch";
import { useEffect, useState } from "react";
import { Badge, ChoiceChip, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { apiRequest } from "@/lib/api/client";
import { useServerAction } from "@/lib/useServerAction";
import { ownerState, type OwnerListing, type OwnerState } from "@/lib/api/ownerListings";
import { formatFcfa, formatPricePeriodSuffix } from "@/lib/format";

const STATES: Record<OwnerState, { label: string; tone: string }> = {
  published: { label: "Publiée", tone: "bg-forest-tint text-forest-ink" },
  review: { label: "En vérification", tone: "bg-ocre-tint text-ocre-ink" },
  correction: { label: "Correction demandée", tone: "bg-terracotta-tint text-terracotta-ink" },
  rejected: { label: "Refusée", tone: "bg-terracotta-tint text-terracotta-ink" },
  draft: { label: "Brouillon", tone: "bg-sand text-sand-ink" },
  archived: { label: "Louée", tone: "bg-sand text-sand-ink" },
};

const FILTERS: { label: string; states: OwnerState[] | null }[] = [
  { label: "Toutes", states: null },
  { label: "Publiées", states: ["published"] },
  { label: "En vérification", states: ["review"] },
  { label: "À corriger", states: ["correction", "rejected"] },
  { label: "Brouillons", states: ["draft"] },
  { label: "Louées", states: ["archived"] },
];

const EDIT_LABELS: Partial<Record<OwnerState, string>> = {
  published: "Modifier",
  review: "Modifier",
  correction: "Corriger et renvoyer",
  rejected: "Corriger et renvoyer",
  draft: "Reprendre",
};

type ListingStats = { views_7d: number; views_30d: number; whatsapp_30d: number; calls_30d: number };

function OwnerCard({ listing, stats, team }: { listing: OwnerListing; stats: ListingStats | null; team: boolean }) {
  const state = ownerState(listing);
  const place = [listing.neighborhood, listing.city].filter(Boolean).join(", ");
  const { busy, error, run } = useServerAction();
  const router = useRouter();
  const toFix = state === "correction" || state === "rejected";
  const [confirm, setConfirm] = useState<"delete" | "rented" | null>(null);
  const tours = listing.panoramas?.length ?? 0;

  async function duplicate() {
    const ok = await run(async () => {
      const copy = await apiRequest<{ id?: number }>(`/listings/${listing.id}/duplicate`, "POST");
      if (copy?.id) router.push(`/publier/${copy.id}`);
    });
    if (!ok) return;
  }

  return (
    <li className="card flex flex-col gap-4 p-5 sm:p-6">
      <div className="flex flex-wrap items-center gap-4">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={listing.photo_urls[0] ?? NO_PHOTO_URL} alt="" className="h-[90px] w-[120px] rounded-[10px] object-cover" />
        <div className="flex min-w-0 flex-[1_1_220px] flex-col gap-1">
          <h2 className="font-serif text-xl font-semibold leading-tight">{listing.title}</h2>
          <span className="text-ink-soft">
            {place} · {formatFcfa(listing.price)} {formatPricePeriodSuffix(listing.price_period)}
          </span>
          {team && listing.owner_contact && (
            <a href={`tel:${listing.owner_contact.phone}`} className="inline-flex w-fit items-center gap-1.5 text-sm font-medium text-forest hover:underline">
              <Phone aria-hidden="true" size={14} />
              {listing.owner_contact.name} · {listing.owner_contact.phone}
            </a>
          )}
        </div>
        <div className="flex flex-wrap gap-1.5">
          <Badge tone={STATES[state].tone}>{STATES[state].label}</Badge>
          {tours > 0 && <Badge tone="bg-forest-deep text-white">360° · {tours}</Badge>}
        </div>
      </div>

      {team && stats && state === "published" && (
        <p className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-soft">
          <span className="inline-flex items-center gap-1.5"><Eye aria-hidden="true" size={15} /> {stats.views_7d} visiteurs cette semaine</span>
          <span>{stats.views_30d} sur 30 jours</span>
          <span>{stats.whatsapp_30d} WhatsApp · {stats.calls_30d} appels</span>
        </p>
      )}

      {toFix && listing.moderation_message && <Notice tone="error">Message de l’équipe : « {listing.moderation_message} »</Notice>}
      {state === "review" && <p className="text-ink-soft">Notre équipe relit l’annonce avant de la publier.</p>}
      {state === "archived" && <p className="text-ink-soft">Ce bien est loué, l’annonce n’est plus dans les résultats. Vous pourrez la remettre en ligne.</p>}
      {error && <Notice tone="error">{error}</Notice>}

      <div className="flex flex-wrap items-center gap-2.5">
        {state === "published" && (
          <Link href={`/annonce/${listing.id}`} className="btn btn-secondary">
            Voir
          </Link>
        )}
        {EDIT_LABELS[state] && (
          <Link href={`/publier/${listing.id}`} className={`btn ${toFix ? "btn-primary" : "btn-secondary"}`}>
            {EDIT_LABELS[state]}
          </Link>
        )}
        {state !== "archived" && (
          <Link href={`/mes-annonces/${listing.id}/visite-360`} className="btn btn-secondary">
            <Rotate3d aria-hidden="true" size={17} />
            Visite 360°
          </Link>
        )}
        {state === "archived" && (
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void run(() => apiRequest(`/listings/${listing.id}/submit`, "POST"))}>
            Remettre en ligne
          </button>
        )}

        {/* Actions moins fréquentes, rangées pour garder la carte lisible. */}
        <details className="group relative sm:ml-auto">
          <summary className="btn btn-secondary cursor-pointer list-none [&::-webkit-details-marker]:hidden" aria-label="Plus d’actions">
            <MoreHorizontal aria-hidden="true" size={18} />
            Plus
          </summary>
          <div className="absolute right-0 z-20 mt-2 flex w-60 flex-col overflow-hidden rounded-[12px] border border-hairline bg-surface py-1 shadow-lg">
            {state === "published" && (
              <button type="button" className="menu-item" onClick={() => setConfirm("rented")}>
                <KeyRound aria-hidden="true" size={16} />
                Marquer comme loué
              </button>
            )}
            {state === "published" && !LAUNCH_MODE && (
              <Link href={`/mes-annonces/${listing.id}/mettre-en-avant`} className="menu-item">
                <Sparkles aria-hidden="true" size={16} />
                Mettre en avant
              </Link>
            )}
            <button type="button" className="menu-item" disabled={busy} onClick={() => void duplicate()}>
              <Copy aria-hidden="true" size={16} />
              Dupliquer
            </button>
            <button type="button" className="menu-item text-terracotta" onClick={() => setConfirm("delete")}>
              <Trash2 aria-hidden="true" size={16} />
              Supprimer
            </button>
          </div>
        </details>
      </div>

      {confirm && (
        <div role="alertdialog" aria-label="Confirmer" className={`flex flex-col gap-3 rounded-[12px] p-4 ${confirm === "delete" ? "bg-terracotta-tint" : "bg-sand"}`}>
          <p className={`font-medium ${confirm === "delete" ? "text-terracotta-ink" : ""}`}>
            {confirm === "delete"
              ? `Supprimer « ${listing.title} » ? L’annonce disparaîtra du site et ne pourra pas être récupérée.`
              : "Marquer ce bien comme loué ? Il quitte les résultats ; sa page affiche « Déjà loué » pendant 30 jours avec des biens similaires."}
          </p>
          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              className={`btn ${confirm === "delete" ? "btn-danger" : "btn-primary"}`}
              disabled={busy}
              onClick={() =>
                void run(() => apiRequest(confirm === "delete" ? `/listings/${listing.id}` : `/listings/${listing.id}/rented`, confirm === "delete" ? "DELETE" : "POST")).then(
                  (ok) => ok && setConfirm(null),
                )
              }
            >
              {busy ? "Un instant…" : confirm === "delete" ? "Oui, supprimer" : "Oui, c’est loué"}
            </button>
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => setConfirm(null)}>
              Annuler
            </button>
          </div>
        </div>
      )}
    </li>
  );
}

export function MyListings({ listings }: { listings: OwnerListing[] }) {
  const [filter, setFilter] = useState(FILTERS[0]);
  const { user } = useSession();
  const team = user?.role === "admin";
  const [stats, setStats] = useState<Record<string, ListingStats>>({});
  const ids = listings.map((listing) => listing.id).join(",");

  useEffect(() => {
    if (!team || ids === "") return;
    let active = true;
    apiRequest<{ items?: Record<string, ListingStats> }>(`/admin/listing-stats?ids=${ids}`)
      .then((result) => active && setStats(result?.items ?? {}))
      .catch(() => undefined);
    return () => {
      active = false;
    };
  }, [team, ids]);
  const visible = filter.states === null ? listings : listings.filter((listing) => filter.states?.includes(ownerState(listing)));

  if (listings.length === 0) {
    return (
      <div className="card flex flex-col items-start gap-3 p-6">
        <h2 className="title-section">Vous n’avez pas encore d’annonce</h2>
        <p className="text-ink-soft">Décrivez votre bien, placez-le sur la carte et ajoutez vos photos.</p>
      </div>
    );
  }
  return (
    <>
      <div role="group" aria-label="Filtrer par statut" className="flex flex-wrap gap-2">
        {FILTERS.map((option) => (
          <ChoiceChip key={option.label} active={option === filter} onClick={() => setFilter(option)}>
            {option.label}
          </ChoiceChip>
        ))}
      </div>
      {visible.length === 0 ? (
        <p className="text-ink-soft">Aucune annonce dans cette catégorie.</p>
      ) : (
        <ul className="flex flex-col gap-5">
          {visible.map((listing) => (
            <OwnerCard key={listing.id} listing={listing} team={team} stats={stats[String(listing.id)] ?? (team ? { views_7d: 0, views_30d: 0, whatsapp_30d: 0, calls_30d: 0 } : null)} />
          ))}
        </ul>
      )}
    </>
  );
}
