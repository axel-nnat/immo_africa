import type { ApplicationListing } from "./applications";

export interface Installment {
  id: number;
  sequence: number;
  amount: number;
  penalty_amount: number;
  total_due: number;
  due_on: string;
  status: "pending" | "paid" | "cancelled";
}

export interface PaymentPlan {
  id: number;
  installments_count: number;
  status: "active" | "completed" | "cancelled";
  installments: Installment[];
}

export interface RentPayment {
  id: number;
  month_number: number;
  due_date: string;
  rent_amount: number;
  charges_amount: number | null;
  status: "due" | "paid" | "late";
  paid_at: string | null;
  reminder_sent_at: string | null;
  plan: PaymentPlan | null;
}

export interface LeaseParty {
  id: number;
  display_name: string;
  phone: string | null;
}

export interface Termination {
  id: number;
  initiated_by: "tenant" | "landlord";
  effective_date: string;
  move_out_inspected_at: string | null;
  move_out_photos: { url: string }[];
  deposit_deduction_amount: number;
  deduction_reason: string | null;
  deposit_return_status: "pending" | "returned" | "disputed";
}

export interface Lease {
  id: number;
  status: "active" | "notice_given" | "terminated" | "disputed";
  monthly_rent: number;
  monthly_charges: number | null;
  deposit_amount: number;
  starts_at: string;
  ends_at: string;
  tenant_notice_days: number;
  landlord_notice_days: number;
  deposit_status: "pending" | "held" | "returned";
  first_rent_status: "pending" | "held" | "released";
  keys_handed_over_at: string | null;
  has_move_in_report: boolean;
  late_rules: { late_penalty_percent: number; grace_days: number };
  max_installments: number;
  payments_open: boolean;
  listing: ApplicationListing | null;
  tenant: LeaseParty;
  landlord: LeaseParty;
  rent_payments: RentPayment[];
  termination: Termination | null;
}

export function rentTotal(rent: Pick<RentPayment, "rent_amount" | "charges_amount">): number {
  return rent.rent_amount + (rent.charges_amount ?? 0);
}

/** Loyer à payer maintenant : le plus ancien qui n'est pas soldé. */
export function currentRent(lease: Lease): RentPayment | null {
  return lease.rent_payments.find((rent) => rent.status !== "paid") ?? null;
}

const DAY = 86_400_000;

/** Partage identique à InstallmentPlanner côté API : multiples de 5 FCFA, reste sur les premiers versements. */
export function previewInstallments(total: number, count: number, startsOn: string): { amount: number; due_on: string }[] {
  const units = total / 5;
  const base = Math.floor(units / count);
  return Array.from({ length: count }, (_, index) => ({
    amount: (base + (index < units % count ? 1 : 0)) * 5,
    due_on: new Date(Date.parse(`${startsOn}T00:00:00Z`) + index * 10 * DAY).toISOString().slice(0, 10),
  }));
}

/** Pénalité d'un versement en retard, arrondie aux 5 FCFA supérieurs. */
export function penaltyOf(amount: number, percent: number): number {
  return Math.ceil(Math.ceil((amount * percent) / 100) / 5) * 5;
}

export function rentSituation(rent: RentPayment, today: string): { label: string; tone: string } {
  if (rent.status === "paid") return { label: "Payé", tone: "bg-forest-tint text-forest-ink" };
  const late = Math.round((Date.parse(today) - Date.parse(rent.due_date)) / DAY);
  const paid = rent.plan?.installments.filter((installment) => installment.status === "paid").length ?? 0;
  if (paid > 0) {
    return { label: `${paid} versement${paid > 1 ? "s" : ""} sur ${rent.plan?.installments_count}`, tone: "bg-ocre-tint text-ocre-ink" };
  }
  if (late > 0) return { label: `En retard de ${late} jour${late > 1 ? "s" : ""}`, tone: "bg-terracotta-tint text-terracotta-ink" };
  return { label: "À venir", tone: "bg-sand text-sand-ink" };
}

/** Adresse d'un fichier protégé, lue avec la session de la personne connectée. */
export function privateFile(path: string): string {
  return `/api/backend${path.replace(/^\/api\/v1/, "")}`;
}
