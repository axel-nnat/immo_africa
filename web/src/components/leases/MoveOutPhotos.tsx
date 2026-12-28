import { privateFile } from "@/lib/api/leases";

/** Photos de sortie, lisibles par les deux parties seulement. */
export function MoveOutPhotos({ photos }: { photos: { url: string }[] }) {
  if (photos.length === 0) return null;
  return (
    <ul aria-label="Photos de l’état des lieux de sortie" className="flex flex-wrap gap-2">
      {photos.map((photo, index) => (
        <li key={photo.url}>
          <a href={privateFile(photo.url)} target="_blank" rel="noreferrer">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={privateFile(photo.url)} alt={`Photo de sortie ${index + 1}`} className="h-20 w-24 rounded-lg object-cover" />
          </a>
        </li>
      ))}
    </ul>
  );
}
