"use client";

import { SiWhatsapp } from "react-icons/si";
import { useContact } from "@/components/layout/SiteSettingsProvider";

/** Bouton WhatsApp vers le numéro de l'équipe ; rien n'est affiché sans numéro. */
export function WhatsappButton({ message, label, className = "btn btn-whatsapp" }: { message: string; label: string; className?: string }) {
  const href = useContact().whatsappLink(message);
  if (!href) return null;
  return (
    <a href={href} target="_blank" rel="noopener noreferrer" className={className}>
      <SiWhatsapp aria-hidden="true" size={18} />
      {label}
    </a>
  );
}
