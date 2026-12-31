"use client";

import { Rotate3d, Trash2 } from "lucide-react";
import Link from "next/link";
import { useState } from "react";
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

function OwnerCard({ listing }: { listing: OwnerListing }) {
  const state = ownerState(listing);
  const place = [listing.neighborhood, listing.city].filter(Boolean).join(", ");
  const { busy, error, run } = useServerAction();
  const toFix = state === "correction" || state === "rejected";
  const [confirming, setConfirming] = useState(false);

  return (
    <li className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-center gap-4">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={listing.photo_urls[0] ?? NO_PHOTO_URL} alt="" className="h-[90px] w-[120px] rounded-[10px] object-cover" />
        <div className="flex min-w-0 flex-[1_1_220px] flex-col gap-1">
          <h2 className="font-serif text-xl font-semibold leading-tight">{listing.title}</h2>
          <span className="text-ink-soft">
            {place} · {formatFcfa(listing.price)} {formatPricePeriodSuffix(listing.price_period)}
          </span>
        </div>
        <Badge tone={STATES[state].tone}>{STATES[state].label}</Badge>
      </div>
      {toFix && listing.moderation_message && <Notice tone="error">Message de l’équipe : « {listing.moderation_message} »</Notice>}
      {state === "review" && <p className="text-ink-soft">Notre équipe relit l’annonce avant de la publier.</p>}
      {state === "archived" && (
        <p className="text-ink-soft">Ce bien est loué, l’annonce n’est plus en ligne. Vous pourrez la remettre en ligne à la fin du bail.</p>
      )}
      {error && <Notice tone="error">{error}</Notice>}
      <div className="flex flex-wrap gap-3">
        {state === "published" && (
          <Link href={`/mes-annonces/${listing.id}/mettre-en-avant`} className="btn btn-primary">
            Mettre en avant
          </Link>
        )}
        {state === "archived" && (
          <button
            type="button"
            className="btn btn-secondary"
            disabled={busy}
            onClick={() => void run(() => apiRequest(`/listings/${listing.id}/submit`, "POST"))}
          >
            Remettre en ligne
          </button>
        )}
        {state === "published" && (
          <Link href={`/annonce/${listing.id}`} className="btn btn-secondary">
            Voir l’annonce
          </Link>
        )}
        {state !== "archived" && (
          <Link href={`/mes-annonces/${listing.id}/visite-360`} className="btn btn-secondary">
            <Rotate3d aria-hidden="true" size={17} />
            Visite 360°{listing.panoramas && listing.panoramas.length > 0 ? ` (${listing.panoramas.length})` : ""}
          </Link>
        )}
        {EDIT_LABELS[state] && (
          <Link href={`/publier/${listing.id}`} className={`btn ${toFix ? "btn-primary" : "btn-secondary"}`}>
            {EDIT_LABELS[state]}
          </Link>
        )}
        {!confirming && (
          <button type="button" className="btn btn-secondary sm:ml-auto" disabled={busy} onClick={() => setConfirming(true)}>
            <Trash2 aria-hidden="true" size={17} />
            Supprimer
          </button>
        )}
      </div>
      {confirming && (
        <div role="alertdialog" aria-label="Confirmer la suppression" className="flex flex-col gap-3 rounded-[12px] bg-terracotta-tint p-4">
          <p className="font-medium text-terracotta-ink">
            Supprimer « {listing.title} » ? L’annonce disparaîtra du site et ne pourra pas être récupérée.
          </p>
          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              className="btn btn-danger"
              disabled={busy}
              onClick={() => void run(() => apiRequest(`/listings/${listing.id}`, "DELETE"))}
            >
              <Trash2 aria-hidden="true" size={17} />
              {busy ? "Suppression…" : "Oui, supprimer"}
            </button>
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => setConfirming(false)}>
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
            <OwnerCard key={listing.id} listing={listing} />
          ))}
        </ul>
      )}
    </>
  );
}
