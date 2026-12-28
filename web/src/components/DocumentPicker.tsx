"use client";

import { DOCUMENT_TYPES } from "@/lib/applicationForm";

/** Choix d’une pièce : nom du fichier choisi et bouton pour le remplacer. */
export function DocumentPicker({ label, file, onChoose }: { label: string; file: File | null; onChoose: (file: File | undefined) => void }) {
  return (
    <div
      className={`flex flex-wrap items-center justify-between gap-3 rounded-xl border border-hairline px-[18px] py-4 ${
        file ? "bg-forest-tint" : "bg-surface"
      }`}
    >
      <span className="min-w-0">
        <strong className="block">{label}</strong>
        <span className="text-[15px] text-ink-soft [overflow-wrap:anywhere]">{file?.name ?? "Aucun fichier"}</span>
      </span>
      <label className="btn btn-secondary cursor-pointer focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-ocre">
        {file ? "Remplacer" : "Choisir un fichier"}
        <span className="sr-only"> : {label}</span>
        <input
          type="file"
          accept={DOCUMENT_TYPES.join(",")}
          className="sr-only"
          onChange={(event) => {
            onChoose(event.target.files?.[0]);
            event.target.value = "";
          }}
        />
      </label>
    </div>
  );
}
