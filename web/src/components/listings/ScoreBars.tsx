import type { PublicInspection } from "@/lib/api/listings";

const INSPECTION_CATEGORIES = [
  ["emplacement_quartier", "Emplacement et quartier"],
  ["securite_surveillance", "Sécurité et surveillance"],
  ["etat_batiment", "État du bâtiment"],
  ["equipements_services", "Équipements et services"],
  ["environnement_cadre_vie", "Environnement et cadre de vie"],
  ["accessibilite_transport", "Accessibilité et transport"],
] as const;

export function ScoreBars({ scores }: { scores: PublicInspection["category_scores"] }) {
  return (
    <ul className="flex flex-col gap-3.5">
      {INSPECTION_CATEGORIES.map(([code, label]) => {
        const score = scores[code];
        const width = Math.min(100, Math.max(0, score ?? 0));
        return (
          <li key={code} className="flex flex-col gap-1.5">
            <span className="flex justify-between gap-3 text-[15px]">
              <span>{label}</span>
              <span className="font-mono font-medium">{score === undefined ? "Non évalué" : `${Math.round(score)}/100`}</span>
            </span>
            <span aria-hidden="true" className="block h-2 rounded-full bg-indigo-tint">
              <span className="block h-2 rounded-full bg-indigo" style={{ width: `${width}%` }} />
            </span>
          </li>
        );
      })}
    </ul>
  );
}
