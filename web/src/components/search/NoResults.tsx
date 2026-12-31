import { SearchX, Sparkles } from "lucide-react";
import Link from "next/link";
import { WhatsappButton } from "@/components/WhatsappButton";

/** Vrai si la recherche porte au moins un critère (hors pagination). */
export function hasSearchFilters(params: URLSearchParams): boolean {
  return [...params.entries()].some(([key, value]) => key !== "page" && value.trim() !== "");
}

export function NoResults({ hasFilters }: { hasFilters: boolean }) {

  if (!hasFilters) {
    return (
      <div className="card flex flex-col items-start gap-4 p-6">
        <span className="grid h-12 w-12 place-items-center rounded-full bg-ocre-tint text-ocre-ink">
          <Sparkles aria-hidden="true" size={24} />
        </span>
        <h2 className="title-section">Les premières annonces arrivent</h2>
        <p className="text-ink-soft">Dites-nous ce que vous cherchez : nous vous prévenons dès qu’un bien correspond.</p>
        <div className="flex flex-wrap gap-3">
          <WhatsappButton message={"Bonjour ImmoAfrica, prévenez-moi quand une annonce correspond à ma recherche. Je cherche : "} label="Être prévenu" />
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
        <WhatsappButton message={"Bonjour ImmoAfrica, prévenez-moi quand une annonce correspond à ma recherche. Je cherche : "} label="Être prévenu" />
      </div>
    </div>
  );
}
