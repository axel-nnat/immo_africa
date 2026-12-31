"use client";

import { ArrowUp } from "lucide-react";
import { useEffect, useState } from "react";

/**
 * Bouton rond « Haut de page », en bas à droite, qui n'apparaît qu'après
 * avoir fait défiler la page. Sur une annonce, il se place au-dessus de la
 * barre de contact du téléphone (voir .back-to-top dans globals.css).
 */
export function BackToTop() {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const onScroll = () => setVisible(window.scrollY > 700);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  function toTop() {
    const reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    window.scrollTo({ top: 0, behavior: reduced ? "auto" : "smooth" });
  }

  return (
    <button
      type="button"
      onClick={toTop}
      aria-label="Revenir en haut de la page"
      tabIndex={visible ? 0 : -1}
      aria-hidden={!visible}
      className={`back-to-top fixed right-4 z-30 grid h-12 w-12 place-items-center rounded-full bg-forest text-white shadow-[0_8px_24px_rgba(15,61,48,0.35)] transition-all duration-300 hover:bg-forest-deep sm:right-6 ${
        visible ? "translate-y-0 opacity-100" : "pointer-events-none translate-y-4 opacity-0"
      }`}
    >
      <ArrowUp aria-hidden="true" size={22} />
    </button>
  );
}
