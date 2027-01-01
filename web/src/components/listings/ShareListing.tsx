"use client";

import { Link2, Share2 } from "lucide-react";
import { useState } from "react";
import { SiWhatsapp } from "react-icons/si";

/**
 * Partager l'annonce : WhatsApp en premier (c'est là que tout se passe),
 * sinon le partage du téléphone ou le lien copié.
 */
export function ShareListing({ title, price, listingId }: { title: string; price: string; listingId: number }) {
  const [copied, setCopied] = useState(false);

  function url(source: string): string {
    return `${window.location.origin}/annonce/${listingId}?utm_source=${source}`;
  }

  function whatsapp() {
    const text = `${title} — ${price}\n${url("whatsapp")}`;
    window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, "_blank", "noopener,noreferrer");
  }

  async function other() {
    const link = url("partage");
    try {
      if (navigator.share) {
        await navigator.share({ title, text: `${title} — ${price}`, url: link });
        return;
      }
      await navigator.clipboard.writeText(link);
      setCopied(true);
      window.setTimeout(() => setCopied(false), 2500);
    } catch {
      // Partage annulé par la personne : rien à faire.
    }
  }

  return (
    <div className="flex flex-wrap items-center gap-2">
      <button type="button" onClick={whatsapp} className="btn btn-secondary min-h-10 py-2">
        <SiWhatsapp aria-hidden="true" size={16} className="text-[#1da851]" />
        Partager
      </button>
      <button type="button" onClick={() => void other()} className="btn btn-secondary min-h-10 py-2" aria-label="Partager autrement ou copier le lien">
        {copied ? <Link2 aria-hidden="true" size={16} /> : <Share2 aria-hidden="true" size={16} />}
        {copied ? "Lien copié" : "Autre"}
      </button>
    </div>
  );
}
