"use client";

import { Heart } from "lucide-react";
import { toggleFavorite, useFavorites } from "@/lib/favorites";

/** Cœur ♡ : garde l'annonce dans « Mes favoris », sur le téléphone du visiteur. */
export function FavoriteButton({ listingId, className = "", withLabel = false }: { listingId: number; className?: string; withLabel?: boolean }) {
  const saved = useFavorites().includes(listingId);
  const label = saved ? "Retirer des favoris" : "Ajouter aux favoris";
  return (
    <button
      type="button"
      aria-pressed={saved}
      aria-label={withLabel ? undefined : label}
      title={label}
      onClick={(event) => {
        event.preventDefault();
        event.stopPropagation();
        toggleFavorite(listingId);
      }}
      className={className}
    >
      <Heart aria-hidden="true" size={withLabel ? 18 : 19} className={saved ? "fill-terracotta text-terracotta" : ""} />
      {withLabel && (saved ? "Dans vos favoris" : "Favori")}
    </button>
  );
}
