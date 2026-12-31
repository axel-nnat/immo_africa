"use client";

import { Rotate3d, Smartphone, X } from "lucide-react";
import { useRef, useState } from "react";
import type { Panorama } from "@/lib/panoramas";
import { TourVisitViewer } from "./TourViewer";

/**
 * Bloc « Visite virtuelle 360° » de l'annonce : une affiche avec la première
 * pièce ; la visite (lourde) ne se charge qu'au toucher, en plein écran.
 */
export function VirtualTour({ panoramas, title }: { panoramas: Panorama[]; title: string }) {
  const dialog = useRef<HTMLDialogElement>(null);
  const [open, setOpen] = useState(false);
  const [currentId, setCurrentId] = useState(panoramas[0]?.id ?? "");
  const first = panoramas[0];
  if (!first) return null;

  function start(id = first.id) {
    setCurrentId(id);
    setOpen(true);
    dialog.current?.showModal();
  }

  return (
    <section aria-labelledby="visite-360" className="flex flex-col gap-3">
      <button
        type="button"
        onClick={() => start()}
        className="group relative isolate block aspect-[4/3] w-full sm:aspect-[21/9] overflow-hidden rounded-[18px] text-left text-white"
      >
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={first.preview_url}
          alt=""
          loading="lazy"
          className="tour-pan absolute inset-0 -z-10 h-full w-[200%] max-w-none object-cover"
        />
        <span aria-hidden="true" className="absolute inset-0 -z-10 bg-gradient-to-r from-black/70 via-black/35 to-black/10" />
        <span className="flex h-full flex-col justify-center gap-2 p-5 sm:p-8">
          <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-[0.12em] backdrop-blur">
            <Rotate3d aria-hidden="true" size={14} />
            Visite 360°
          </span>
          <span id="visite-360" className="font-serif text-2xl font-semibold leading-tight sm:text-3xl">
            Visitez comme si vous y étiez
          </span>
          <span className="max-w-[44ch] text-sm text-white/85 sm:text-base">
            {panoramas.length} pièce{panoramas.length > 1 ? "s" : ""} à explorer. Faites glisser pour regarder autour de vous.
          </span>
          <span className="mt-1 inline-flex w-fit items-center gap-2 rounded-full bg-white px-5 py-2.5 font-semibold text-forest-deep shadow-lg transition-transform group-hover:scale-[1.03]">
            <Rotate3d aria-hidden="true" size={18} />
            Commencer la visite
          </span>
        </span>
      </button>

      {panoramas.length > 1 && (
        <ul aria-label="Pièces de la visite" className="flex gap-2.5 overflow-x-auto pb-1">
          {panoramas.map((room) => (
            <li key={room.id} className="shrink-0">
              <button type="button" onClick={() => start(room.id)} className="group flex w-28 flex-col gap-1 text-left sm:w-32">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={room.preview_url} alt="" loading="lazy" className="aspect-[2/1] w-full rounded-[10px] object-cover transition group-hover:opacity-90" />
                <span className="truncate text-sm font-medium">{room.room}</span>
              </button>
            </li>
          ))}
        </ul>
      )}

      <dialog
        ref={dialog}
        aria-label={`Visite 360° : ${title}`}
        onClose={() => setOpen(false)}
        className="m-0 h-dvh max-h-none w-screen max-w-none bg-black p-0 text-white backdrop:bg-black"
      >
        <div className="relative flex h-full w-full flex-col">
          <div className="relative min-h-0 flex-1">
            {open && <TourVisitViewer panoramas={panoramas} currentId={currentId} onRoomChange={setCurrentId} />}
            <button
              type="button"
              onClick={() => dialog.current?.close()}
              aria-label="Fermer la visite"
              className="absolute right-3 top-3 z-[200] grid h-11 w-11 place-items-center rounded-full bg-black/55 text-white backdrop-blur hover:bg-black/75"
            >
              <X aria-hidden="true" size={22} />
            </button>
            <p className="pointer-events-none absolute left-3 top-3 z-[200] hidden max-w-[60%] items-center gap-2 rounded-full bg-black/55 px-3 py-1.5 text-sm backdrop-blur sm:inline-flex">
              <Smartphone aria-hidden="true" size={15} />
              Glissez pour regarder, touchez les flèches pour changer de pièce
            </p>
          </div>
          {panoramas.length > 1 && (
            <nav aria-label="Changer de pièce" className="flex shrink-0 gap-2 overflow-x-auto bg-black px-3 py-2.5">
              {panoramas.map((room) => (
                <button
                  key={room.id}
                  type="button"
                  aria-current={room.id === currentId}
                  onClick={() => setCurrentId(room.id)}
                  className={`min-h-10 shrink-0 rounded-full px-4 text-sm font-semibold transition ${
                    room.id === currentId ? "bg-white text-forest-deep" : "bg-white/12 text-white hover:bg-white/20"
                  }`}
                >
                  {room.room}
                </button>
              ))}
            </nav>
          )}
        </div>
      </dialog>
    </section>
  );
}
