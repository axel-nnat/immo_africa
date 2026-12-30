import type { Metadata } from "next";

export const SITE_NAME = "ImmoAfrica";
export const SITE_DESCRIPTION =
  "Logements, locaux et salles vérifiés à Douala, Yaoundé et Kribi. Prix en FCFA, contact direct sur WhatsApp.";

export const DEFAULT_SHARE_IMAGE = {
  url: "/og-image.png",
  width: 1200,
  height: 630,
  alt: "ImmoAfrica : logements, locaux et salles vérifiés à Douala, Yaoundé et Kribi",
};

/**
 * Titre, description et aperçu de partage (WhatsApp, Facebook…) d'une page.
 * Sans `image`, l'aperçu reprend l'image du site (public/og-image.png).
 */
export function pageMetadata({
  title,
  description,
  path,
  image,
}: {
  title: string;
  description: string;
  path: string;
  image?: { url: string; alt: string } | null;
}): Metadata {
  // Toujours une image : une page qui définit son propre Open Graph n'hérite d'aucune image.
  const images = image ? [{ url: image.url, alt: image.alt }] : [DEFAULT_SHARE_IMAGE];
  return {
    title,
    description,
    alternates: { canonical: path },
    openGraph: {
      type: "website",
      siteName: SITE_NAME,
      locale: "fr_FR",
      url: path,
      title,
      description,
      images,
    },
    twitter: {
      card: "summary_large_image",
      title,
      description,
      images,
    },
  };
}

/** Coupe un texte au dernier mot entier, pour les descriptions d'aperçu. */
export function excerpt(text: string, max = 160): string {
  const clean = text.replace(/\s+/g, " ").trim();
  if (clean.length <= max) return clean;
  const cut = clean.slice(0, max - 1);
  return `${cut.slice(0, Math.max(cut.lastIndexOf(" "), max - 20))}…`;
}
