import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import { SiteFooter } from "./SiteFooter";

afterEach(cleanup);

describe("pied de page", () => {
  it("propose la recherche par usage et par ville", () => {
    render(<SiteFooter />);
    expect(screen.getByRole("link", { name: "Logements" }).getAttribute("href")).toBe("/recherche?usage_class=residential");
    expect(screen.getByRole("link", { name: "Salles de réception" }).getAttribute("href")).toBe("/recherche?usage_class=event");
    expect(screen.getByRole("link", { name: "Douala" }).getAttribute("href")).toBe("/recherche?city=Douala");
  });

  it("mène aux pages des propriétaires et de l'équipe", () => {
    render(<SiteFooter />);
    expect(screen.getByRole("link", { name: "Proposer mon bien" }).getAttribute("href")).toBe("/proposer-un-bien");
    expect(screen.getByRole("link", { name: "Qui sommes-nous ?" }).getAttribute("href")).toBe("/a-propos");
    expect(screen.getByText(/Tous droits réservés/)).toBeTruthy();
  });
});
