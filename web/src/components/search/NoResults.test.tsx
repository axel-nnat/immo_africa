import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import { hasSearchFilters, NoResults } from "./NoResults";

afterEach(cleanup);

describe("recherche sans résultat", () => {
  it("ignore la pagination pour savoir si des filtres sont posés", () => {
    expect(hasSearchFilters(new URLSearchParams(""))).toBe(false);
    expect(hasSearchFilters(new URLSearchParams("page=2"))).toBe(false);
    expect(hasSearchFilters(new URLSearchParams("q="))).toBe(false);
    expect(hasSearchFilters(new URLSearchParams("city=Douala"))).toBe(true);
  });

  it("annonce les premières annonces quand rien n'est filtré", () => {
    render(<NoResults hasFilters={false} />);
    expect(screen.getByRole("heading", { name: "Les premières annonces arrivent" })).toBeTruthy();
    expect(screen.queryByText("Effacer les filtres")).toBeNull();
  });

  it("propose d'effacer les filtres quand une recherche ne donne rien", () => {
    render(<NoResults hasFilters />);
    expect(screen.getByRole("heading", { name: "Aucune annonce ne correspond" })).toBeTruthy();
    expect(screen.getByRole("link", { name: "Effacer les filtres" }).getAttribute("href")).toBe("/recherche");
  });
});
