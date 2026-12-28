import { describe, expect, it } from "vitest";
import { penaltyOf, previewInstallments, privateFile, rentSituation, type RentPayment } from "./leases";

const rent = (changes: Partial<RentPayment>): RentPayment => ({
  id: 1,
  month_number: 1,
  due_date: "2027-01-05",
  rent_amount: 65000,
  charges_amount: 5000,
  status: "due",
  paid_at: null,
  reminder_sent_at: null,
  plan: null,
  ...changes,
});

describe("loyers", () => {
  it("partage le loyer comme l'API, tous les dix jours", () => {
    expect(previewInstallments(70000, 3, "2027-01-05")).toEqual([
      { amount: 23335, due_on: "2027-01-05" },
      { amount: 23335, due_on: "2027-01-15" },
      { amount: 23330, due_on: "2027-01-25" },
    ]);
  });

  it("arrondit la pénalité aux 5 FCFA supérieurs", () => {
    expect(penaltyOf(35000, 2)).toBe(700);
    expect(penaltyOf(23335, 2)).toBe(470);
    expect(penaltyOf(35000, 0)).toBe(0);
  });

  it("décrit la situation d'une échéance", () => {
    expect(rentSituation(rent({ status: "paid" }), "2027-01-11").label).toBe("Payé");
    expect(rentSituation(rent({ status: "late" }), "2027-01-11").label).toBe("En retard de 6 jours");
    expect(rentSituation(rent({}), "2027-01-05").label).toBe("À venir");
  });

  it("fait passer les fichiers protégés par la session", () => {
    expect(privateFile("/api/v1/leases/4/photos/move-out/0")).toBe("/api/backend/leases/4/photos/move-out/0");
  });
});
