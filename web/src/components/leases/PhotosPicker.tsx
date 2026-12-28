"use client";

const MAX_PHOTOS = 8;
const MAX_BYTES = 8 * 1024 * 1024;
/** Taille maximale d'un envoi complet, limite commune à l'API et au serveur web. */
const MAX_TOTAL_BYTES = 18 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];

export function photosError(files: File[]): string | null {
  if (files.length > MAX_PHOTOS) return `Choisissez ${MAX_PHOTOS} photos au maximum.`;
  if (files.some((file) => !TYPES.includes(file.type))) return "Choisissez des photos JPG, PNG ou WebP.";
  if (files.some((file) => file.size > MAX_BYTES)) return "Une photo dépasse 8 Mo.";
  if (files.reduce((sum, file) => sum + file.size, 0) > MAX_TOTAL_BYTES) return "Ces photos dépassent 18 Mo au total. Choisissez-en moins.";
  return null;
}

export function PhotosPicker({ label, files, kept = 0, onChoose }: { label: string; files: File[]; kept?: number; onChoose: (files: File[]) => void }) {
  const count = files.length || kept;
  return (
    <div className={`flex flex-wrap items-center justify-between gap-3 rounded-xl border border-hairline px-[18px] py-4 ${count ? "bg-forest-tint" : ""}`}>
      <span>
        <strong className="block">{label}</strong>
        <span className="text-[15px] text-ink-soft">{count ? `${count} photo${count > 1 ? "s" : ""}` : "Aucune photo"}</span>
      </span>
      <label className="btn btn-secondary cursor-pointer focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-ocre">
        {count ? "Remplacer" : "Ajouter des photos"}
        <span className="sr-only"> : {label}</span>
        <input
          type="file"
          multiple
          accept={TYPES.join(",")}
          className="sr-only"
          onChange={(event) => {
            if (event.target.files?.length) onChoose([...event.target.files]);
            event.target.value = "";
          }}
        />
      </label>
    </div>
  );
}
