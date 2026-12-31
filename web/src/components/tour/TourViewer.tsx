"use client";

import dynamic from "next/dynamic";

/** Le lecteur 360° (WebGL) n'est chargé qu'à l'ouverture de la visite. */
function Loading() {
  return <div className="grid h-full w-full place-items-center bg-black text-white/80">Chargement de la visite…</div>;
}

export const TourVisitViewer = dynamic(() => import("./TourViewerClient").then((module) => module.TourVisitViewer), {
  ssr: false,
  loading: Loading,
});

export const TourEditViewer = dynamic(() => import("./TourViewerClient").then((module) => module.TourEditViewer), {
  ssr: false,
  loading: Loading,
});
