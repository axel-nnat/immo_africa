"use client";

import { Heart } from "lucide-react";
import Link from "next/link";
import { useFavorites } from "@/lib/favorites";

/** Lien « Favoris » de l'en-tête, avec le nombre d'annonces gardées. */
export function FavoritesLink() {
  const count = useFavorites().length;
  return (
    <Link href="/favoris" className="inline-flex min-h-[46px] items-center gap-1.5 text-[15px] font-medium hover:text-forest">
      <Heart aria-hidden="true" size={18} className={count > 0 ? "fill-terracotta text-terracotta" : ""} />
      Favoris
      {count > 0 && (
        <span className="grid h-5 min-w-5 place-items-center rounded-full bg-terracotta px-1.5 text-xs font-semibold text-white">{count}</span>
      )}
    </Link>
  );
}
