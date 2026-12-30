/**
 * Phase de lancement : l'équipe publie les annonces elle-même et les
 * visiteurs la contactent sans compte (WhatsApp ou « Être rappelé »).
 * La connexion par SMS, les dossiers de location, les réservations et les
 * paiements restent dans le code mais ne sont plus proposés aux visiteurs.
 * Passer à `false` pour revenir au parcours complet.
 */
export const LAUNCH_MODE = true;

/**
 * Numéro WhatsApp de l'équipe. Sur Render, le repère ci-dessous est remplacé
 * au démarrage par CONTACT_WHATSAPP (ou ADMIN_PHONE), comme l'adresse du site.
 */
const RAW_CONTACT_WHATSAPP = process.env.NEXT_PUBLIC_CONTACT_WHATSAPP ?? "";

/** Numéro au format +237XXXXXXXXX, ou null s'il n'est pas configuré. */
export function contactWhatsapp(raw: string = RAW_CONTACT_WHATSAPP): string | null {
  const digits = raw.replace(/\D/g, "").replace(/^(00)?237(?=\d{9}$)/, "");
  return /^\d{9}$/.test(digits) ? `+237${digits}` : null;
}

/** Lien wa.me avec un message déjà rédigé, ou null sans numéro configuré. */
export function whatsappLink(message: string, raw?: string): string | null {
  const phone = contactWhatsapp(raw);
  if (!phone) return null;
  return `https://wa.me/${phone.slice(1)}?text=${encodeURIComponent(message)}`;
}
