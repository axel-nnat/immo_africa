import { describe, expect, it } from "vitest";
import { mapSeekerApplication, progressOf, type SeekerApplication } from "./api/applications";
import { documentError, INITIAL_FIELDS, normalizeGuarantorPhone, stepError, toFormData } from "./applicationForm";
import { formatDate, withDe } from "./format";

const TODAY = "2026-12-28";
const pdf = new File(["x"], "cni.pdf", { type: "application/pdf" });

describe("application form", () => {
  it("requires a start date that is not past", () => {
    expect(stepError(1, INITIAL_FIELDS, TODAY)).toMatch(/date/);
    expect(stepError(1, { ...INITIAL_FIELDS, startDate: "2026-12-27" }, TODAY)).toMatch(/passée/);
    expect(stepError(1, { ...INITIAL_FIELDS, startDate: TODAY }, TODAY)).toBeNull();
  });

  it("requires both documents in an accepted format", () => {
    expect(stepError(2, { ...INITIAL_FIELDS, idDocument: pdf }, TODAY)).toMatch(/deux pièces/);
    expect(stepError(2, { ...INITIAL_FIELDS, idDocument: pdf, incomeProof: pdf }, TODAY)).toBeNull();
    expect(documentError(pdf)).toBeNull();
    expect(documentError(new File(["x"], "a.docx", { type: "application/msword" }))).toMatch(/PDF/);
    const heavy = new File([new Uint8Array(8 * 1024 * 1024 + 1)], "a.pdf", { type: "application/pdf" });
    expect(documentError(heavy)).toMatch(/8 Mo/);
  });

  it("makes the guarantor optional in Cameroon and mandatory from abroad", () => {
    expect(stepError(3, INITIAL_FIELDS, TODAY)).toBeNull();
    expect(stepError(3, { ...INITIAL_FIELDS, abroad: true }, TODAY)).toMatch(/garant/);
    expect(stepError(3, { ...INITIAL_FIELDS, guarantorName: "Marie" }, TODAY)).toMatch(/téléphone/);
    expect(stepError(3, { ...INITIAL_FIELDS, guarantorName: "Marie", guarantorPhone: "12" }, TODAY)).toMatch(/Vérifiez/);
  });

  it("accepts local and foreign guarantor numbers", () => {
    expect(normalizeGuarantorPhone("6 77 00 00 00")).toBe("+237677000000");
    expect(normalizeGuarantorPhone("0033 6 12 34 56 78")).toBe("+33612345678");
    expect(normalizeGuarantorPhone("bonjour")).toBeNull();
  });

  it("sends no guarantor field when none was given", () => {
    const form = toFormData(7, { ...INITIAL_FIELDS, startDate: TODAY, idDocument: pdf, incomeProof: pdf });
    expect(form.get("is_diaspora")).toBe("0");
    expect(form.get("documents[id_document]")).toBeInstanceOf(File);
    expect([...form.keys()].some((key) => key.startsWith("guarantor_info"))).toBe(false);
  });
});

describe("applications", () => {
  it("drops the documents and the guarantor before reaching the browser", () => {
    const raw = { id: 1, status: "draft", documents: { id_document: "a" }, guarantor_info: { phone: "1" } };
    const mapped = mapSeekerApplication(raw as unknown as SeekerApplication);
    expect(mapped).not.toHaveProperty("documents");
    expect(mapped).not.toHaveProperty("guarantor_info");
  });

  it("tracks progress only for applications under way", () => {
    expect(progressOf("forwarded_to_owner")).toBe(3);
    expect(progressOf("withdrawn")).toBe(0);
  });

  it("elides before a vowel", () => {
    expect(withDe("Aline T.")).toBe("d’Aline T.");
    expect(withDe("Mireille N.")).toBe("de Mireille N.");
  });

  it("formats a plain date without shifting the day", () => {
    expect(formatDate("2027-02-01")).toBe("1er février 2027");
  });
});
