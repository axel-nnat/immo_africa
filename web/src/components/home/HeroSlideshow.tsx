"use client";

import { Pause, Play } from "lucide-react";
import { useEffect, useState, useSyncExternalStore } from "react";

/**
 * Photos libres de droits (licence Unsplash). Une photo de réserve, « quartiers »,
 * est aussi dans public/images/accueil pour un changement futur.
 */
export const HERO_SLIDES = [
  { name: "ville", label: "Yaoundé" },
  { name: "salon", label: "Logements" },
  { name: "boutique", label: "Locaux commerciaux" },
  { name: "salle", label: "Salles de réception" },
] as const;

const INTERVAL_MS = 6000;
const REDUCED_MOTION = "(prefers-reduced-motion: reduce)";

function subscribeReducedMotion(onChange: () => void) {
  const media = window.matchMedia(REDUCED_MOTION);
  media.addEventListener("change", onChange);
  return () => media.removeEventListener("change", onChange);
}

/**
 * Diaporama de fond de l'accueil : fondu toutes les 6 secondes avec un zoom très
 * lent. Il s'arrête si le visiteur demande moins d'animations, si l'onglet est
 * caché, ou avec le bouton pause (règle d'accessibilité pour tout mouvement de
 * plus de 5 secondes).
 */
export function HeroSlideshow() {
  const reducedMotion = useSyncExternalStore(
    subscribeReducedMotion,
    () => window.matchMedia(REDUCED_MOTION).matches,
    () => false,
  );
  const [current, setCurrent] = useState(0);
  const [paused, setPaused] = useState(false);
  const playing = !paused && !reducedMotion;

  useEffect(() => {
    if (!playing) return;
    const timer = window.setInterval(() => {
      if (document.visibilityState === "visible") setCurrent((index) => (index + 1) % HERO_SLIDES.length);
    }, INTERVAL_MS);
    return () => window.clearInterval(timer);
  }, [playing]);

  return (
    <>
      <div aria-hidden="true" className="absolute inset-0 overflow-hidden bg-forest-deep">
        {HERO_SLIDES.map((slide, index) => (
          <picture key={slide.name}>
            <source media="(min-width: 768px)" srcSet={`/images/accueil/${slide.name}-1920.webp`} type="image/webp" />
            <img
              src={`/images/accueil/${slide.name}-960.webp`}
              alt=""
              width={960}
              height={540}
              loading={index === 0 ? "eager" : "lazy"}
              fetchPriority={index === 0 ? "high" : "low"}
              className={`absolute inset-0 h-full w-full object-cover transition-opacity duration-[1400ms] ease-out ${
                index === current ? "opacity-100" : "opacity-0"
              } ${index === current && playing ? "hero-zoom" : ""}`}
            />
          </picture>
        ))}
        {/* Voile sombre : le texte blanc reste lisible quelle que soit la photo. */}
        <div className="absolute inset-0 bg-gradient-to-b from-black/55 via-black/35 to-black/65" />
      </div>

      <div className="absolute bottom-4 right-4 z-10 flex items-center gap-2 sm:bottom-6 sm:right-6">
        <span className="hidden rounded-full bg-black/45 px-3 py-1.5 text-sm font-medium text-white backdrop-blur-sm sm:inline">
          {HERO_SLIDES[current].label}
        </span>
        <div className="flex items-center gap-1.5 rounded-full bg-black/45 px-2.5 py-2 backdrop-blur-sm">
          {HERO_SLIDES.map((slide, index) => (
            <button
              key={slide.name}
              type="button"
              aria-label={`Photo ${index + 1} : ${slide.label}`}
              aria-current={index === current}
              onClick={() => setCurrent(index)}
              className={`h-2 rounded-full transition-all ${index === current ? "w-6 bg-white" : "w-2 bg-white/50 hover:bg-white/80"}`}
            />
          ))}
        </div>
        {!reducedMotion && (
          <button
            type="button"
            onClick={() => setPaused((value) => !value)}
            aria-label={paused ? "Reprendre le diaporama" : "Mettre le diaporama en pause"}
            className="grid h-9 w-9 place-items-center rounded-full bg-black/45 text-white backdrop-blur-sm hover:bg-black/60"
          >
            {paused ? <Play aria-hidden="true" size={16} /> : <Pause aria-hidden="true" size={16} />}
          </button>
        )}
      </div>
    </>
  );
}
