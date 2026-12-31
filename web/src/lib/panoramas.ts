/** Visite virtuelle 360° : une photo panoramique par pièce, et des passages entre pièces. */
export interface PanoramaLink {
  to: string;
  yaw: number;
  pitch: number;
}

export interface Panorama {
  id: string;
  room: string;
  url: string;
  preview_url: string;
  /** Direction regardée en entrant dans la pièce (radians). */
  yaw: number;
  links: PanoramaLink[];
}

export const ROOM_SUGGESTIONS = [
  "Salon",
  "Chambre",
  "Chambre 2",
  "Cuisine",
  "Salle de bain",
  "Entrée",
  "Couloir",
  "Terrasse",
  "Balcon",
  "Cour",
  "Façade",
  "Boutique",
  "Bureau",
  "Salle",
] as const;

const MAX_WIDTH = 4096;

function isUrl(value: unknown): value is string {
  return typeof value === "string" && /^https?:\/\//.test(value);
}

function finite(value: unknown, fallback = 0): number {
  const number = typeof value === "number" ? value : Number(value);
  return Number.isFinite(number) ? number : fallback;
}

/** Ne garde que des pièces bien formées, et des passages vers des pièces qui existent. */
export function mapPanoramas(raw: unknown): Panorama[] {
  if (!Array.isArray(raw)) return [];
  const rooms = raw.flatMap((item): Panorama[] => {
    if (typeof item !== "object" || item === null) return [];
    const value = item as Record<string, unknown>;
    if (typeof value.id !== "string" || !isUrl(value.url)) return [];
    return [
      {
        id: value.id,
        room: typeof value.room === "string" && value.room.trim() ? value.room.trim() : "Pièce",
        url: value.url,
        preview_url: isUrl(value.preview_url) ? value.preview_url : value.url,
        yaw: finite(value.yaw),
        links: Array.isArray(value.links)
          ? value.links.flatMap((link): PanoramaLink[] => {
              if (typeof link !== "object" || link === null) return [];
              const { to, yaw, pitch } = link as Record<string, unknown>;
              return typeof to === "string" ? [{ to, yaw: finite(yaw), pitch: finite(pitch) }] : [];
            })
          : [],
      },
    ];
  });
  const ids = new Set(rooms.map((room) => room.id));
  return rooms.map((room) => ({ ...room, links: room.links.filter((link) => link.to !== room.id && ids.has(link.to)) }));
}

/** Vrai si l'image a le format d'une photo 360° (deux fois plus large que haute). */
export function isPanoramaRatio(width: number, height: number): boolean {
  return height > 0 && Math.abs(width / height - 2) <= 0.05;
}

/**
 * Réduit la photo 360° dans le navigateur (4096 × 2048 au plus) avant
 * l'envoi : moins de données mobiles, et un affichage fluide sur téléphone.
 */
export async function preparePanorama(file: File): Promise<{ blob: Blob; name: string }> {
  let bitmap: ImageBitmap;
  try {
    bitmap = await createImageBitmap(file);
  } catch {
    throw new Error("Cette image ne peut pas être lue. Choisissez une photo JPEG.");
  }
  const { width, height } = bitmap;
  if (!isPanoramaRatio(width, height)) {
    bitmap.close();
    throw new Error("Ce n’est pas une photo 360° : elle doit être deux fois plus large que haute (format « équirectangulaire »).");
  }
  if (width < 2000) {
    bitmap.close();
    throw new Error("Cette photo 360° est trop petite (2 000 pixels de large au moins).");
  }
  const targetWidth = Math.min(MAX_WIDTH, width);
  const canvas = document.createElement("canvas");
  canvas.width = targetWidth;
  canvas.height = Math.round(targetWidth / 2);
  const context = canvas.getContext("2d");
  if (!context) {
    bitmap.close();
    throw new Error("Votre navigateur ne peut pas préparer cette photo.");
  }
  context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
  bitmap.close();

  const encode = (type: string, quality: number) =>
    new Promise<Blob | null>((resolve) => canvas.toBlob((blob) => resolve(blob), type, quality));
  // WebP si le navigateur sait le produire, sinon JPEG.
  const webp = await encode("image/webp", 0.85);
  if (webp && webp.type === "image/webp") return { blob: webp, name: "panorama.webp" };
  const jpeg = await encode("image/jpeg", 0.85);
  if (!jpeg) throw new Error("Votre navigateur ne peut pas préparer cette photo.");
  return { blob: jpeg, name: "panorama.jpg" };
}
