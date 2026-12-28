"use client";

import dynamic from "next/dynamic";

export const LocationPicker = dynamic(() => import("./LocationPickerClient").then((module) => module.LocationPickerClient), {
  ssr: false,
  loading: () => (
    <div className="flex h-[320px] items-center justify-center rounded-xl bg-hairline text-ink-soft">Chargement de la carte…</div>
  ),
});
