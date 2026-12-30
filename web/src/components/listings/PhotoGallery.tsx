"use client";

import { ChevronLeft, ChevronRight, Images, Maximize2, X } from "lucide-react";
import { useRef, useState, type RefObject, type UIEvent } from "react";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";

/**
 * Galerie à faire glisser du doigt (défilement natif « scroll-snap », sans
 * bibliothèque lourde), avec compteur, flèches sur ordinateur et plein écran.
 */
export function PhotoGallery({ urls, title }: { urls: string[]; title: string }) {
  const [current, setCurrent] = useState(0);
  const track = useRef<HTMLDivElement>(null);
  const viewer = useRef<HTMLDialogElement>(null);
  const viewerTrack = useRef<HTMLDivElement>(null);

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

  function onScroll(event: UIEvent<HTMLDivElement>) {
    const element = event.currentTarget;
    const index = Math.round(element.scrollLeft / Math.max(element.clientWidth, 1));
    if (index !== current) setCurrent(Math.min(Math.max(index, 0), urls.length - 1));
  }

  function goTo(index: number, target = track.current) {
    const next = (index + urls.length) % urls.length;
    target?.scrollTo?.({ left: next * target.clientWidth, behavior: "smooth" });
    setCurrent(next);
  }

  function openViewer() {
    viewer.current?.showModal();
    // Le plein écran s'ouvre sur la photo affichée.
    requestAnimationFrame(() => {
      const element = viewerTrack.current;
      if (element) element.scrollLeft = current * element.clientWidth;
    });
  }

  const slides = (eager: boolean, fit: "cover" | "contain") =>
    urls.map((url, index) => (
      <div key={url} className="relative h-full w-full shrink-0 snap-center">
        {/* Les variantes sont déjà redimensionnées ; chargement direct pour le cache hors ligne. */}
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={url}
          alt={`${title}, photo ${index + 1} sur ${urls.length}`}
          loading={eager && index === 0 ? "eager" : "lazy"}
          className={`h-full w-full ${fit === "cover" ? "object-cover" : "object-contain"}`}
        />
      </div>
    ));

  const arrows = (target: RefObject<HTMLDivElement | null>, dark = false) =>
    urls.length > 1 && (
      <>
        {[
          { label: "Photo précédente", Icon: ChevronLeft, side: "left-3", step: -1 },
          { label: "Photo suivante", Icon: ChevronRight, side: "right-3", step: 1 },
        ].map(({ label, Icon, side, step }) => (
          <button
            key={label}
            type="button"
            aria-label={label}
            onClick={() => goTo(current + step, target.current)}
            className={`absolute top-1/2 hidden h-10 w-10 -translate-y-1/2 place-items-center rounded-full shadow-md transition hover:scale-105 sm:grid ${side} ${
              dark ? "bg-white/15 text-white hover:bg-white/25" : "bg-white/90 text-ink hover:bg-white"
            }`}
          >
            <Icon aria-hidden="true" size={22} />
          </button>
        ))}
      </>
    );

  return (
    <section aria-label="Photos de l’annonce" className="flex flex-col gap-2.5">
      <div className="relative overflow-hidden rounded-[14px] bg-hairline">
        <div
          ref={track}
          onScroll={onScroll}
          className="flex aspect-[4/3] snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] sm:aspect-[16/10]"
        >
          {slides(true, "cover")}
        </div>
        {arrows(track)}
        <span className="absolute bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1 text-sm font-medium text-white">
          <Images aria-hidden="true" size={15} />
          {current + 1} / {urls.length}
        </span>
        <button
          type="button"
          onClick={openViewer}
          aria-label="Voir les photos en plein écran"
          className="absolute bottom-3 right-3 grid h-10 w-10 place-items-center rounded-full bg-black/60 text-white hover:bg-black/75"
        >
          <Maximize2 aria-hidden="true" size={18} />
        </button>
      </div>

      {urls.length > 1 && (
        <div className="hidden grid-cols-5 gap-2.5 sm:grid">
          {urls.map((url, index) => (
            <button
              key={url}
              type="button"
              aria-label={`Afficher la photo ${index + 1}`}
              aria-pressed={index === current}
              onClick={() => goTo(index)}
              className={`overflow-hidden rounded-[10px] border-[3px] transition ${index === current ? "border-forest" : "border-transparent opacity-80 hover:opacity-100"}`}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={url} alt="" loading="lazy" className="aspect-[4/3] w-full object-cover" />
            </button>
          ))}
        </div>
      )}

      <dialog
        ref={viewer}
        aria-label={`Photos : ${title}`}
        className="m-0 h-dvh max-h-none w-screen max-w-none bg-black p-0 backdrop:bg-black"
        onClose={() => goTo(current)}
      >
        <div className="relative h-full w-full">
          <div ref={viewerTrack} onScroll={onScroll} className="flex h-full snap-x snap-mandatory overflow-x-auto [scrollbar-width:none]">
            {slides(false, "contain")}
          </div>
          {arrows(viewerTrack, true)}
          <span className="absolute left-4 top-4 rounded-full bg-white/15 px-3 py-1 text-sm font-medium text-white">
            {current + 1} / {urls.length}
          </span>
          <button
            type="button"
            onClick={() => viewer.current?.close()}
            aria-label="Fermer le plein écran"
            className="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-full bg-white/15 text-white hover:bg-white/25"
          >
            <X aria-hidden="true" size={22} />
          </button>
        </div>
      </dialog>
    </section>
  );
}
