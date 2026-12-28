import { describe, expect, it } from "vitest";
import { addDays, daysBetween, isTaken, monthGrid, stayError, stayPrice, todayInDouala } from "./booking";

const TODAY = "2027-01-10";
const BLOCKED = [{ start_at: "2027-01-15", end_at: "2027-01-18" }];

describe("séjour à la journée", () => {
  it("laisse libre le jour du départ d'un autre client", () => {
    expect(isTaken("2027-01-14", BLOCKED)).toBe(false);
    expect(isTaken("2027-01-15", BLOCKED)).toBe(true);
    expect(isTaken("2027-01-17", BLOCKED)).toBe(true);
    expect(isTaken("2027-01-18", BLOCKED)).toBe(false);
  });

  it("refuse les dates trop proches, prises ou trop longues", () => {
    expect(stayError("2027-01-22", "2027-01-25", BLOCKED, TODAY)).toBeNull();
    expect(stayError("2027-01-13", "2027-01-15", BLOCKED, TODAY)).toBeNull();
    expect(stayError("2027-01-11", "2027-01-13", BLOCKED, TODAY)).not.toBeNull();
    expect(stayError("2027-01-14", "2027-01-19", BLOCKED, TODAY)).not.toBeNull();
    expect(stayError("2027-01-22", "2027-03-22", BLOCKED, TODAY)).not.toBeNull();
    expect(stayError("2027-01-25", "2027-01-22", BLOCKED, TODAY)).not.toBeNull();
  });

  it("arrondit les frais au multiple de 5 le plus proche, comme l'API", () => {
    expect(stayPrice(60000, 3)).toMatchObject({ subtotal: 180000, fee: 5400, total: 185400 });
    expect(stayPrice(15250, 1).fee).toBe(460);
    expect(stayPrice(15200, 1).fee).toBe(455);
  });

  it("compte les jours et bâtit la grille à partir du lundi", () => {
    expect(addDays("2027-02-27", 2)).toBe("2027-03-01");
    expect(daysBetween("2027-01-22", "2027-01-25")).toBe(3);
    const january = monthGrid(2027, 0);
    expect(january.slice(0, 5)).toEqual([null, null, null, null, "2027-01-01"]);
    expect(january.filter(Boolean)).toHaveLength(31);
  });

  it("suit l'heure de Douala", () => {
    expect(todayInDouala(new Date("2027-01-10T23:30:00Z"))).toBe("2027-01-11");
  });
});
