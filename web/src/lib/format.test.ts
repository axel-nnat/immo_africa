import { describe, expect, it } from "vitest";
import { formatFcfa } from "./format";

describe("formatFcfa", () => {
  it("formats prices with regular spaces and the FCFA currency", () => {
    expect(formatFcfa(1_100_000)).toBe("1 100 000 FCFA");
    expect(formatFcfa(1_100_000)).not.toMatch(/[€$]/);
  });
});
