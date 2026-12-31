"use client";

import { ChevronLeft, ChevronRight, Images, Maximize2, X } from "lucide-react";
import { useRef, useState, type KeyboardEvent, type PointerEvent, type UIEvent } from "react";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";

/** Écart le plus court entre deux photos, en tournant (la dernière touche la première). */
export function circularOffset(index: number, current: number, count: number): number {
  let offset = index - current;
  if (offset > count / 2) offset -= count;
  if (offset < -count / 2) offset += count;
  return offset;
}

/** Position en 3D d'une photo du carrousel selon son écart avec la photo affichée. */
export function coverflowStyle(offset: number): { transform: string; opacity: number; zIndex: number } {
  const distance = Math.abs(offset);
  return {
    transform: `translateX(${offset * 62}%) translateZ(${-distance * 200}px) rotateY(${-Math.sign(offset) * Math.min(distance, 1) * 42}deg) scale(${1 - Math.min(distance, 2) * 0.06})`,
    opacity: distance > 2 ? 0 : distance === 2 ? 0.55 : 1,
    zIndex: 20 - distance,
  };
}

/**
 * Galerie en carrousel 3D : la photo affichée au centre, les voisines
 * inclinées de chaque côté, le tout sur un fond flouté de la photo. Se
 * fait glisser du doigt, au clavier ou avec les flèches ; un toucher sur
 * la photo du centre l'ouvre en plein écran.
 */
export function PhotoGallery({ urls, title }: { urls: string[]; title: string }) {
  const [current, setCurrent] = useState(0);
  const viewer = useRef<HTMLDialogElement>(null);
  const viewerTrack = useRef<HTMLDivElement>(null);
  const drag = useRef<{ x: number; moved: boolean } | null>(null);

  if (urls.length === 0) {
    return (
      <figure className="relative overflow-hidden rounded-[18px]">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={NO_PHOTO_URL} alt="" className="aspect-[16/10] w-full object-cover" />
        <figcaption className="absolute bottom-3 left-3 rounded-lg bg-white/90 px-3 py-1.5 text-sm font-medium">Aucune photo disponible</figcaption>
      </figure>
    );
  }

  const count = urls.length;

  function goTo(index: number) {
    const next = (index + count) % count;
    setCurrent(next);
    const element = viewerTrack.current;
    if (element && viewer.current?.open) element.scrollTo?.({ left: next * element.clientWidth, behavior: "smooth" });
  }

  function onViewerScroll(event: UIEvent<HTMLDivElement>) {
    const element = event.currentTarget;
    const index = Math.round(element.scrollLeft / Math.max(element.clientWidth, 1));
    if (index !== current) setCurrent(Math.min(Math.max(index, 0), count - 1));
  }

  function openViewer() {
    viewer.current?.showModal();
    // Le plein écran s'ouvre sur la photo affichée.
    requestAnimationFrame(() => {
      const element = viewerTrack.current;
      if (element) element.scrollLeft = current * element.clientWidth;
    });
  }

  function onPointerDown(event: PointerEvent<HTMLDivElement>) {
    drag.current = { x: event.clientX, moved: false };
  }

  function onPointerUp(event: PointerEvent<HTMLDivElement>) {
    if (!drag.current) return;
    const dx = event.clientX - drag.current.x;
    if (Math.abs(dx) > 40) {
      drag.current.moved = true;
      goTo(current + (dx < 0 ? 1 : -1));
    }
  }

  function onSlideClick(index: number) {
    // Un glissement ne doit pas ouvrir la photo à la fin du geste.
    if (drag.current?.moved) {
      drag.current = null;
      return;
    }
    drag.current = null;
    if (index === current) openViewer();
    else goTo(index);
  }

  function onKeyDown(event: KeyboardEvent<HTMLDivElement>) {
    if (event.key === "ArrowRight") goTo(current + 1);
    else if (event.key === "ArrowLeft") goTo(current - 1);
    else if (event.key === "Enter") openViewer();
    else return;
    event.preventDefault();
  }

  const arrows = (dark: boolean) =>
    count > 1 &&
    [
      { label: "Photo précédente", Icon: ChevronLeft, side: "left-3 sm:left-4", step: -1 },
      { label: "Photo suivante", Icon: ChevronRight, side: "right-3 sm:right-4", step: 1 },
    ].map(({ label, Icon, side, step }) => (
      <button
        key={label}
        type="button"
        aria-label={label}
        onClick={() => goTo(current + step)}
        className={`absolute top-1/2 z-30 hidden h-11 w-11 -translate-y-1/2 place-items-center rounded-full backdrop-blur transition hover:scale-105 sm:grid ${side} ${
          dark ? "bg-white/15 text-white hover:bg-white/25" : "bg-white/90 text-ink shadow-lg hover:bg-white"
        }`}
      >
        <Icon aria-hidden="true" size={22} />
      </button>
    ));

  return (
    <section aria-label="Photos de l’annonce" className="flex flex-col gap-3">
      <div className="relative isolate aspect-[4/3] overflow-hidden rounded-[18px] bg-forest-deep sm:aspect-[16/9]">
        {/* Fond : la photo affichée, floutée, pour une ambiance assortie à chaque image. */}
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          key={urls[current]}
          src={urls[current]}
          alt=""
          aria-hidden="true"
          className="gallery-ambient absolute inset-0 -z-10 h-full w-full scale-125 object-cover opacity-70 blur-2xl"
        />
        <div aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-b from-black/25 via-black/10 to-black/45" />

        <div
          role="group"
          aria-roledescription="carrousel"
          aria-label={`${title} : photo ${current + 1} sur ${count}. Flèches gauche et droite pour changer, Entrée pour agrandir.`}
          tabIndex={0}
          onKeyDown={onKeyDown}
          onPointerDown={onPointerDown}
          onPointerUp={onPointerUp}
          className="gallery-stage absolute inset-0 flex touch-pan-y select-none items-center justify-center [perspective:1400px] focus-visible:outline-none"
        >
          {urls.map((url, index) => {
            const offset = circularOffset(index, current, count);
            const style = coverflowStyle(offset);
            return (
              <div
                key={url}
                onClick={() => onSlideClick(index)}
                style={style}
                aria-hidden={offset !== 0}
                className={`absolute aspect-[4/3] w-[76%] cursor-pointer overflow-hidden rounded-[14px] shadow-[0_24px_60px_rgba(0,0,0,0.45)] ring-1 ring-white/20 transition-[transform,opacity] duration-700 ease-[cubic-bezier(0.22,0.8,0.2,1)] [transform-style:preserve-3d] motion-reduce:transition-none sm:w-[64%] ${
                  Math.abs(offset) > 2 ? "pointer-events-none" : ""
                }`}
              >
                {/* Les variantes sont déjà redimensionnées ; chargement direct pour le cache hors ligne. */}
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img
                  src={url}
                  alt={`${title}, photo ${index + 1} sur ${count}`}
                  loading={index === 0 ? "eager" : "lazy"}
                  draggable={false}
                  className="h-full w-full object-cover"
                />
                {/* Reflet léger sur les photos de côté, pour la profondeur. */}
                <span
                  aria-hidden="true"
                  className="pointer-events-none absolute inset-0 bg-gradient-to-r from-black/35 to-transparent transition-opacity duration-700"
                  style={{ opacity: offset === 0 ? 0 : 1, transform: offset < 0 ? "scaleX(-1)" : undefined }}
                />
              </div>
            );
          })}
        </div>

        {arrows(false)}
        <span className="absolute bottom-3 left-3 z-30 inline-flex items-center gap-1.5 rounded-full bg-black/55 px-3 py-1 text-sm font-medium text-white backdrop-blur sm:bottom-4 sm:left-4">
          <Images aria-hidden="true" size={15} />
          {current + 1} / {count}
        </span>
        <button
          type="button"
          onClick={openViewer}
          aria-label="Voir les photos en plein écran"
          className="absolute bottom-3 right-3 z-30 grid h-10 w-10 place-items-center rounded-full bg-black/55 text-white backdrop-blur hover:bg-black/75 sm:bottom-4 sm:right-4"
        >
          <Maximize2 aria-hidden="true" size={18} />
        </button>
      </div>

      {count > 1 && (
        <div className="flex snap-x gap-2.5 overflow-x-auto pb-1 [scrollbar-width:thin]">
          {urls.map((url, index) => (
            <button
              key={url}
              type="button"
              aria-label={`Afficher la photo ${index + 1}`}
              aria-pressed={index === current}
              onClick={() => goTo(index)}
              className={`w-24 shrink-0 snap-start overflow-hidden rounded-[10px] ring-[3px] ring-offset-2 ring-offset-page transition duration-300 sm:w-28 ${
                index === current ? "-translate-y-0.5 ring-forest" : "opacity-70 ring-transparent hover:opacity-100"
              }`}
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
      >
        <div className="relative h-full w-full">
          <div ref={viewerTrack} onScroll={onViewerScroll} className="flex h-full snap-x snap-mandatory overflow-x-auto [scrollbar-width:none]">
            {urls.map((url, index) => (
              <div key={url} className="relative h-full w-full shrink-0 snap-center">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={url} alt={`${title}, photo ${index + 1} sur ${count}`} loading="lazy" className="h-full w-full object-contain" />
              </div>
            ))}
          </div>
          {arrows(true)}
          <span className="absolute left-4 top-4 rounded-full bg-white/15 px-3 py-1 text-sm font-medium text-white">
            {current + 1} / {count}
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
