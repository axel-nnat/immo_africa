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
