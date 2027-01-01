"use client";

import { Heart } from "lucide-react";
import Link from "next/link";
import { useEffect, useState } from "react";
import { ListingCard } from "@/components/search/ListingCard";
import { Notice } from "@/components/primitives";
import { PUBLIC_API_BASE_URL } from "@/lib/api";
import { useFavorites } from "@/lib/favorites";
import type { ListingSearchResult } from "@/lib/types";

export function FavoritesList() {
  const ids = useFavorites();
  const [items, setItems] = useState<ListingSearchResult[] | null>(null);
  const [error, setError] = useState(false);
  const key = ids.join(",");

  useEffect(() => {
    if (key === "") return;
    let active = true;
    fetch(`${PUBLIC_API_BASE_URL}/api/v1/listings/cards?ids=${key}`, { headers: { Accept: "application/json" } })
      .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
      .then((body: { data?: { items?: ListingSearchResult[] } }) => {
        if (!active) return;
        setError(false);
        setItems(Array.isArray(body.data?.items) ? body.data.items : []);
      })
      .catch(() => active && setError(true));
    return () => {
      active = false;
    };
  }, [key]);

  if (ids.length === 0) {
    return (
      <div className="card flex flex-col items-start gap-3 p-6">
        <span className="grid h-12 w-12 place-items-center rounded-full bg-terracotta-tint text-terracotta">
          <Heart aria-hidden="true" size={24} />
        </span>
        <h2 className="title-section">Aucun favori pour l’instant</h2>
        <p className="text-ink-soft">Touchez le cœur ♡ d’une annonce pour la retrouver ici, même plus tard.</p>
        <Link href="/recherche" className="btn btn-primary">
          Voir les annonces
        </Link>
      </div>
    );
  }
  if (error) return <Notice tone="error">Vos favoris ne s’affichent pas pour le moment. Réessayez dans quelques instants.</Notice>;
  if (items === null) return <p className="text-ink-soft">Chargement de vos favoris…</p>;

  const missing = ids.length - items.length;
  return (
    <div className="flex flex-col gap-4">
      {missing > 0 && <p className="text-sm text-ink-soft">{missing === 1 ? "Une annonce n’est plus en ligne." : `${missing} annonces ne sont plus en ligne.`}</p>}
      <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((listing) => (
          <li key={listing.id}>
            <ListingCard listing={listing} layout="tile" />
          </li>
        ))}
      </ul>
    </div>
  );
}
