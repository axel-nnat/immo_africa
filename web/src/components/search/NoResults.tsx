import { SearchX, Sparkles } from "lucide-react";
import Link from "next/link";
import { SiWhatsapp } from "react-icons/si";
import { whatsappLink } from "@/lib/launch";

/** Vrai si la recherche porte au moins un critère (hors pagination). */
export function hasSearchFilters(params: URLSearchParams): boolean {
  return [...params.entries()].some(([key, value]) => key !== "page" && value.trim() !== "");
}

export function NoResults({ hasFilters }: { hasFilters: boolean }) {
  const whatsapp = whatsappLink("Bonjour ImmoAfrica, prévenez-moi quand une annonce correspond à ma recherche. Je cherche : ");

  if (!hasFilters) {
    return (
      <div className="card flex flex-col items-start gap-4 p-6">
        <span className="grid h-12 w-12 place-items-center rounded-full bg-ocre-tint text-ocre-ink">
          <Sparkles aria-hidden="true" size={24} />
        </span>
        <h2 className="title-section">Les premières annonces arrivent</h2>
        <p className="text-ink-soft">Dites-nous ce que vous cherchez : nous vous prévenons dès qu’un bien correspond.</p>
        <div className="flex flex-wrap gap-3">
          {whatsapp && (
            <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
              <SiWhatsapp aria-hidden="true" size={18} />
              Être prévenu
            </a>
          )}
          <Link href="/proposer-un-bien" className="btn btn-secondary">
            Proposer mon bien
          </Link>
        </div>
      </div>
    );
  }

  return (
    <div className="card flex flex-col items-start gap-3 p-6">
      <span className="grid h-12 w-12 place-items-center rounded-full bg-sand text-sand-ink">
        <SearchX aria-hidden="true" size={24} />
      </span>
      <h2 className="title-section">Aucune annonce ne correspond</h2>
      <p className="text-ink-soft">Essayez un autre repère, une autre ville ou un budget plus large.</p>
      <div className="flex flex-wrap gap-3">
        <Link href="/recherche" className="btn btn-secondary">
          Effacer les filtres
        </Link>
        {whatsapp && (
          <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
            <SiWhatsapp aria-hidden="true" size={18} />
            Être prévenu
          </a>
        )}
      </div>
    </div>
  );
}
