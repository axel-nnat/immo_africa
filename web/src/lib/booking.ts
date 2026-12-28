/** Règles de App\Services\Bookings (config/bookings.php), reprises ici pour afficher le prix avant l'envoi. */
export const SEEKER_FEE_PERCENT = 3;
export const MINIMUM_ADVANCE_DAYS = 2;
export const MAXIMUM_STAY_DAYS = 30;
/** Nombre de mois ouverts dans le calendrier. */
export const CALENDAR_MONTHS = 6;

export interface BlockedRange {
  start_at: string;
  end_at: string;
}

const DAY = 86_400_000;

function toUtc(day: string): number {
  return Date.parse(`${day}T00:00:00Z`);
}

export function addDays(day: string, count: number): string {
  return new Date(toUtc(day) + count * DAY).toISOString().slice(0, 10);
}

export function daysBetween(start: string, end: string): number {
  return Math.round((toUtc(end) - toUtc(start)) / DAY);
}

/** Date du jour à Douala, où que soit le navigateur. */
export function todayInDouala(now = new Date()): string {
  return new Intl.DateTimeFormat("en-CA", { timeZone: "Africa/Douala" }).format(now);
}

/** Le jour du départ reste libre pour l'arrivée suivante. */
export function isTaken(day: string, blocked: BlockedRange[]): boolean {
  return blocked.some((range) => day >= range.start_at && day < range.end_at);
}

export function stayError(start: string, end: string, blocked: BlockedRange[], today: string): string | null {
  const days = daysBetween(start, end);
  if (!(days >= 1)) return "Le départ doit suivre l’arrivée.";
  if (start < addDays(today, MINIMUM_ADVANCE_DAYS)) return `Réservez au moins ${MINIMUM_ADVANCE_DAYS} jours à l’avance.`;
  if (days > MAXIMUM_STAY_DAYS) return `Une réservation dure ${MAXIMUM_STAY_DAYS} jours au maximum.`;
  if (blocked.some((range) => start < range.end_at && end > range.start_at)) return "Une partie de ces dates est déjà prise.";
  return null;
}

export function stayPrice(pricePerDay: number, days: number) {
  const subtotal = pricePerDay * days;
  const fee = Math.round((subtotal * SEEKER_FEE_PERCENT) / 500) * 5;
  return { subtotal, fee, total: subtotal + fee };
}

/** Grille d'un mois, semaines du lundi au dimanche ; null pour les cases vides. */
export function monthGrid(year: number, month: number): (string | null)[] {
  const first = new Date(Date.UTC(year, month, 1));
  const count = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
  const leading = (first.getUTCDay() + 6) % 7;
  return [
    ...Array.from({ length: leading }, () => null),
    ...Array.from({ length: count }, (_, index) => addDays(first.toISOString().slice(0, 10), index)),
  ];
}

/** Seuls les biens « Évènement » loués à la journée se réservent en ligne. */
export function isBookable(listing: { usage_class: string | null; price_period: string | null; price: number | null }): boolean {
  return listing.usage_class === "event" && listing.price_period === "day" && listing.price !== null;
}
