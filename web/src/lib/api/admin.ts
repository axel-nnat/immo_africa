import type { UserRole } from "@/lib/session/types";
import type { ApplicationListing } from "./applications";

export type CniSide = "recto" | "verso";

export interface PendingIdentity {
  id: number;
  name: string | null;
  city: string | null;
  role: UserRole | null;
  phone: string;
  submitted_at: string | null;
  /** Nature du fichier ; null s'il n'est plus sur le serveur. */
  files: Record<CniSide, "image" | "pdf" | null>;
}

export interface InspectionListing extends ApplicationListing {
  landmark: string | null;
  indice_immoafrica: number | null;
}

export interface InspectionCategory {
  code: string;
  label: string;
  weight: number;
  criteria: { id: number; label: string }[];
}

export type Scores = Record<number, number>;

/** Note d'une rubrique sur 100 ; null tant qu'aucun critère n'est noté. */
export function categoryPercent(category: InspectionCategory, scores: Scores): number | null {
  const given = category.criteria.filter(({ id }) => scores[id] !== undefined);
  if (given.length === 0) return null;
  return (given.reduce((sum, { id }) => sum + scores[id], 0) / (given.length * 5)) * 100;
}

/** Même calcul que l'API : chaque rubrique compte selon son poids. */
export function inspectionIndex(categories: InspectionCategory[], scores: Scores): number {
  return Math.round(categories.reduce((sum, category) => sum + ((categoryPercent(category, scores) ?? 0) * category.weight) / 100, 0));
}
