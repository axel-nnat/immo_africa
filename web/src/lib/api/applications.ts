export type ApplicationStatus =
  | "draft"
  | "submitted"
  | "under_review"
  | "forwarded_to_owner"
  | "accepted"
  | "rejected"
  | "withdrawn"
  | "lease_signed";

export interface ApplicationListing {
  id: number;
  owner_id: number;
  status: string;
  title: string;
  neighborhood: string | null;
  city: string | null;
  price: number | null;
  charges: number | null;
  photo_url: string | null;
}

interface ApplicationBase {
  id: number;
  status: ApplicationStatus;
  /** null si l'annonce a été supprimée depuis. */
  listing: ApplicationListing | null;
  is_diaspora: boolean;
  desired_start_date: string | null;
  lease_duration_months: number;
  security_deposit_months: number | null;
  submitted_at: string | null;
  decision_note: string | null;
}

/** Dossier vu par son auteur. Les pièces et le garant ne sont pas repris : aucun écran ne les affiche. */
export type SeekerApplication = ApplicationBase;

/** Dossier vu par le propriétaire : jamais les pièces ni les coordonnées du garant. */
export interface OwnerApplication extends ApplicationBase {
  seeker: { id: number; display_name: string; identity_verified: boolean };
  seeker_reliability_score: number;
  documents_complete: boolean;
  guarantor_provided: boolean;
}

function mapBase(value: ApplicationBase): ApplicationBase {
  return {
    id: value.id,
    status: value.status,
    listing: value.listing,
    is_diaspora: value.is_diaspora,
    desired_start_date: value.desired_start_date,
    lease_duration_months: value.lease_duration_months,
    security_deposit_months: value.security_deposit_months,
    submitted_at: value.submitted_at,
    decision_note: value.decision_note,
  };
}

/** Écarte les chemins des pièces et le garant avant tout envoi au navigateur. */
export function mapSeekerApplication(value: SeekerApplication): SeekerApplication {
  return mapBase(value);
}

export function mapOwnerApplication(value: OwnerApplication): OwnerApplication {
  return {
    ...mapBase(value),
    seeker: value.seeker,
    seeker_reliability_score: value.seeker_reliability_score,
    documents_complete: value.documents_complete,
    guarantor_provided: value.guarantor_provided,
  };
}

export const PROGRESS_STEPS = ["Soumis", "Dossier complet", "Transmis au propriétaire", "Réponse"] as const;

/** Nombre d'étapes atteintes ; 0 pour un dossier qui n'est pas en cours. */
export function progressOf(status: ApplicationStatus): number {
  switch (status) {
    case "submitted":
      return 1;
    case "under_review":
      return 2;
    case "forwarded_to_owner":
      return 3;
    case "accepted":
    case "lease_signed":
      return 4;
    default:
      return 0;
  }
}

export function canWithdraw(status: ApplicationStatus): boolean {
  return ["draft", "submitted", "under_review", "forwarded_to_owner"].includes(status);
}
