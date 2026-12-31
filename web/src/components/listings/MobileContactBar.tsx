"use client";

import { Phone } from "lucide-react";
import { SiWhatsapp } from "react-icons/si";
import { useContact } from "@/components/layout/SiteSettingsProvider";

/**
 * Barre de contact fixée en bas de l'écran sur téléphone : le prix et les deux
 * façons de nous joindre restent sous le pouce pendant toute la lecture.
 */
export function MobileContactBar({ price, whatsappMessage }: { price: string; whatsappMessage: string }) {
  const contact = useContact();
  const whatsapp = contact.whatsappLink(whatsappMessage);
  const phone = contact.contact_phone;
  if (!whatsapp && !phone) return null;

  return (
    <div data-contact-bar className="fixed inset-x-0 bottom-0 z-40 border-t border-hairline bg-surface/95 px-4 pb-[max(12px,env(safe-area-inset-bottom))] pt-3 shadow-[0_-6px_24px_rgba(28,27,25,0.08)] backdrop-blur lg:hidden">
      <div className="mx-auto flex max-w-[1160px] items-center gap-3">
        <p className="min-w-0 flex-1 truncate text-[17px] font-semibold">{price}</p>
        {phone && (
          <a href={`tel:${phone}`} aria-label="Appeler" className="btn btn-secondary h-[46px] w-[46px] shrink-0 px-0">
            <Phone aria-hidden="true" size={20} />
          </a>
        )}
        {whatsapp && (
          <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp shrink-0">
            <SiWhatsapp aria-hidden="true" size={18} />
            WhatsApp
          </a>
        )}
      </div>
    </div>
  );
}
