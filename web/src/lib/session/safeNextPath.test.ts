import { describe, expect, it } from "vitest";
import { homeForRole, safeNextPath } from "./types";

describe("safeNextPath", () => {
  it("keeps internal paths", () => {
    expect(safeNextPath("/annonce/12?contact=1")).toBe("/annonce/12?contact=1");
  });

  it.each([null, "", "https://exemple.test", "//exemple.test", "/\\exemple.test", "/\t/exemple.test", "javascript:alert(1)"])(
    "rejects %j",
    (value) => expect(safeNextPath(value)).toBeNull(),
  );
});

describe("homeForRole", () => {
  it("sends each role to its own space", () => {
    expect(homeForRole("admin")).toBe("/admin/moderation");
    expect(homeForRole("owner")).toBe("/mes-annonces");
    expect(homeForRole("seeker")).toBe("/recherche");
    expect(homeForRole(null)).toBe("/recherche");
  });
});
