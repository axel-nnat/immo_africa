import { normalizePhone } from "@/lib/phone";

export interface ApplicationFields {
  startDate: string;
  months: 12 | 24 | 36;
  depositMonths: 1 | 2;
  abroad: boolean;
  idDocument: File | null;
  incomeProof: File | null;
  guarantorName: string;
  guarantorPhone: string;
  guarantorLink: string;
}

export const DOCUMENT_TYPES = ["image/jpeg", "image/png", "application/pdf"];
const MAX_DOCUMENT_BYTES = 8 * 1024 * 1024;

export const INITIAL_FIELDS: ApplicationFields = {
  startDate: "",
  months: 12,
  depositMonths: 1,
  abroad: false,
  idDocument: null,
  incomeProof: null,
  guarantorName: "",
  guarantorPhone: "",
  guarantorLink: "",
};

export function documentLabels(abroad: boolean): { id: string; income: string } {
  return abroad
    ? { id: "Passeport", income: "Relevés bancaires (3 mois)" }
    : { id: "CNI", income: "3 fiches de paie" };
}

export function documentError(file: File): string | null {
  if (!DOCUMENT_TYPES.includes(file.type)) return "Choisissez une photo JPG ou PNG, ou un PDF.";
  if (file.size > MAX_DOCUMENT_BYTES) return "Ce fichier dépasse 8 Mo.";
  return null;
}

/** Date du jour au format attendu par un champ date, dans le fuseau du visiteur. */
export function localDate(date: Date): string {
  const pad = (value: number) => String(value).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** Un numéro camerounais, ou un numéro étranger écrit avec son indicatif (+33…). */
export function normalizeGuarantorPhone(value: string): string | null {
  const local = normalizePhone(value);
  if (local) return local;
  const compact = value.replace(/[\s().-]/g, "").replace(/^00/, "+");
  return /^\+[1-9]\d{7,14}$/.test(compact) ? compact : null;
}

export function stepError(step: number, fields: ApplicationFields, today: string): string | null {
  if (step === 1) {
    if (!fields.startDate) return "Indiquez la date d’entrée souhaitée.";
    if (fields.startDate < today) return "La date d’entrée ne peut pas être passée.";
  }
  if (step === 2 && (!fields.idDocument || !fields.incomeProof)) return "Ajoutez les deux pièces pour continuer.";
  if (step === 3) {
    const empty = [fields.guarantorName, fields.guarantorPhone, fields.guarantorLink].every((value) => !value.trim());
    if (empty && !fields.abroad) return null;
    if (!fields.guarantorName.trim() || !fields.guarantorPhone.trim()) return "Indiquez le nom et le téléphone de votre garant.";
    if (!normalizeGuarantorPhone(fields.guarantorPhone)) {
      return "Vérifiez le téléphone du garant : 9 chiffres commençant par 6, ou l’indicatif du pays devant (+33…).";
    }
  }
  return null;
}

export function toFormData(listingId: number, fields: ApplicationFields): FormData {
  const form = new FormData();
  form.append("listing_id", String(listingId));
  form.append("is_diaspora", fields.abroad ? "1" : "0");
  form.append("desired_start_date", fields.startDate);
  form.append("lease_duration_months", String(fields.months));
  form.append("security_deposit_months", String(fields.depositMonths));
  if (fields.idDocument) form.append("documents[id_document]", fields.idDocument);
  if (fields.incomeProof) form.append("documents[income_proof]", fields.incomeProof);
  const phone = normalizeGuarantorPhone(fields.guarantorPhone);
  if (fields.guarantorName.trim() && phone) {
    form.append("guarantor_info[full_name]", fields.guarantorName.trim());
    form.append("guarantor_info[phone]", phone);
    if (fields.guarantorLink.trim()) form.append("guarantor_info[relationship]", fields.guarantorLink.trim());
  }
  return form;
}
