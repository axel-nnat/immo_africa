export function formatFcfa(amount: number | null | undefined): string {
  if (amount === null || amount === undefined) return "Prix non communiqué";
  const formatted = new Intl.NumberFormat("fr-FR").format(Math.round(amount));
  return `${formatted.replace(/[\u00a0\u202f]/g, " ")} FCFA`;
}

export function formatPricePeriodSuffix(period: "month" | "day" | "one_time" | null): string {
  switch (period) {
    case "month":
      return "/mois";
    case "day":
      return "/jour";
    default:
      return "";
  }
}

export function formatSurface(surfaceM2: number | null | undefined): string | null {
  if (surfaceM2 === null || surfaceM2 === undefined) return null;
  return `${new Intl.NumberFormat("fr-FR").format(surfaceM2)} m²`;
}

/** « 2027-02-01 » reste le 1er février quel que soit le fuseau : une date seule est lue à midi. */
export function formatDate(value: string): string {
  const date = new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? `${value}T12:00:00` : value);
  return new Intl.DateTimeFormat("fr-FR", { day: "numeric", month: "long", year: "numeric" }).format(date).replace(/^1 /, "1er ");
}

/** « d’Aline », « de Mireille ». */
export function withDe(name: string): string {
  return /^[aeiouyàâäéèêëîïôöùûü]/i.test(name) ? `d’${name}` : `de ${name}`;
}

/** « du 22 au 25 janvier 2027 », « du 30 décembre 2026 au 2 janvier 2027 ». */
export function formatDateRange(start: string, end: string): string {
  const [startDay, startMonth, startYear] = formatDate(start).split(" ");
  const [, endMonth, endYear] = formatDate(end).split(" ");
  if (startYear !== endYear) return `du ${startDay} ${startMonth} ${startYear} au ${formatDate(end)}`;
  return `du ${startDay}${startMonth === endMonth ? "" : ` ${startMonth}`} au ${formatDate(end)}`;
}

/** « janvier » ou « janvier 2027 ». */
export function formatMonth(value: string, withYear = false): string {
  const date = new Date(`${value.slice(0, 10)}T12:00:00`);
  return new Intl.DateTimeFormat("fr-FR", { month: "long", ...(withYear ? { year: "numeric" } : {}) }).format(date);
}

/** « 6 99 60 99 61 » à partir de « +237699609961 ». */
export function formatPhone(value: string): string {
  const match = /^\+?237(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/.exec(value);
  return match ? match.slice(1).join(" ") : value;
}

/** « le 29 décembre à 09:30 », heure de Douala. */
export function formatDeadline(value: string): string {
  const parts = { timeZone: "Africa/Douala" } as const;
  const date = new Date(value);
  const day = new Intl.DateTimeFormat("fr-FR", { ...parts, day: "numeric", month: "long" }).format(date);
  const time = new Intl.DateTimeFormat("fr-FR", { ...parts, hour: "2-digit", minute: "2-digit" }).format(date);
  return `le ${day} à ${time}`;
}
