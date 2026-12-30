export type UserRole = "seeker" | "owner" | "agent" | "admin";

export interface SessionUser {
  id: number;
  name: string | null;
  phone: string;
  email: string | null;
  whatsapp_number: string | null;
  city: string | null;
  role: UserRole | null;
  verification: { identity_verified: boolean };
  cni_review_status: "not_submitted" | "pending_manual_review" | "verified" | "rejected";
  cni_review_note: string | null;
  agent_certification_status: string | null;
}

// L'administrateur publie aussi : pendant le lancement, l'équipe met en ligne les biens qu'on lui confie.
export const PUBLISHER_ROLES: readonly UserRole[] = ["owner", "agent", "admin"];

export function homeForRole(role: UserRole | null): string {
  if (role === "admin") return "/admin/contacts";
  if (role === "owner" || role === "agent") return "/mes-annonces";
  return "/recherche";
}

/** N'accepte qu'un chemin interne : évite qu'un lien de connexion renvoie vers un autre site. */
export function safeNextPath(value: string | null | undefined): string | null {
  if (!value || !value.startsWith("/") || /^\/[/\\]/.test(value) || /[\u0000-\u001f\\]/.test(value)) return null;
  return value;
}
