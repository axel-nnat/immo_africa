/** Accepte « 6 99 00 00 01 », « +237 699… » ou « 00237 699… ». */
export function normalizePhone(value: string): string | null {
  const digits = value.replace(/\D/g, "").replace(/^(00)?237(?=\d{9}$)/, "");
  return /^6\d{8}$/.test(digits) ? `+237${digits}` : null;
}
