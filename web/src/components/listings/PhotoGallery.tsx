"use client";

import { useState } from "react";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";

export function PhotoGallery({ urls, title }: { urls: string[]; title: string }) {
  const [current, setCurrent] = useState(0);

  if (urls.length === 0) {
    return (
      <figure className="relative overflow-hidden rounded-[14px]">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={NO_PHOTO_URL} alt="" className="aspect-[16/10] w-full object-cover" />
        <figcaption className="absolute bottom-3 left-3 rounded-lg bg-white/90 px-3 py-1.5 text-sm font-medium">
          Aucune photo disponible
        </figcaption>
      </figure>
    );
  }

  return (
    <section aria-label="Photos de l’annonce" className="flex flex-col gap-2.5">
      {/* Les variantes sont déjà redimensionnées ; chargement direct pour le cache hors ligne. */}
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img
        src={urls[current]}
        alt={`${title}, photo ${current + 1} sur ${urls.length}`}
        className="aspect-[16/10] w-full rounded-[14px] bg-hairline object-cover"
      />
      {urls.length > 1 && (
        <div className="grid grid-cols-4 gap-2.5 sm:grid-cols-5">
          {urls.map((url, index) => (
            <button
              key={url}
              type="button"
              aria-label={`Afficher la photo ${index + 1}`}
              aria-pressed={index === current}
              onClick={() => setCurrent(index)}
              className={`overflow-hidden rounded-[10px] border-[3px] ${index === current ? "border-forest" : "border-transparent"}`}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={url} alt="" loading="lazy" className="aspect-[4/3] w-full object-cover" />
            </button>
          ))}
        </div>
      )}
    </section>
  );
}
