import { act, cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { HERO_SLIDES, HeroSlideshow } from "./HeroSlideshow";

function mockReducedMotion(reduce: boolean) {
  vi.stubGlobal("matchMedia", (query: string) => ({
    matches: reduce && query.includes("reduce"),
    addEventListener: () => undefined,
    removeEventListener: () => undefined,
  }));
}

// Le premier rendu peut être lent quand toute la suite tourne en parallèle.
vi.setConfig({ testTimeout: 15000 });

beforeEach(() => vi.useFakeTimers());
afterEach(() => {
  cleanup();
  vi.useRealTimers();
  vi.unstubAllGlobals();
});

const currentDot = () => screen.getAllByRole("button", { name: /^Photo \d/ }).findIndex((dot) => dot.getAttribute("aria-current") === "true");

describe("diaporama de l'accueil", () => {
  it("passe à la photo suivante toutes les 6 secondes", () => {
    mockReducedMotion(false);
    render(<HeroSlideshow />);
    expect(currentDot()).toBe(0);
    act(() => vi.advanceTimersByTime(6000));
    expect(currentDot()).toBe(1);
  });

  it("s'arrête avec le bouton pause", () => {
    mockReducedMotion(false);
    render(<HeroSlideshow />);
    fireEvent.click(screen.getByRole("button", { name: "Mettre le diaporama en pause" }));
    act(() => vi.advanceTimersByTime(20000));
    expect(currentDot()).toBe(0);
    expect(screen.getByRole("button", { name: "Reprendre le diaporama" })).toBeTruthy();
  });

  it("reste sur la première photo si le visiteur demande moins d'animations", () => {
    mockReducedMotion(true);
    render(<HeroSlideshow />);
    act(() => vi.advanceTimersByTime(20000));
    expect(currentDot()).toBe(0);
    expect(screen.queryByRole("button", { name: /diaporama/ })).toBeNull();
  });

  it("permet de choisir une photo avec les points", () => {
    mockReducedMotion(false);
    render(<HeroSlideshow />);
    fireEvent.click(screen.getByRole("button", { name: `Photo 3 : ${HERO_SLIDES[2].label}` }));
    expect(currentDot()).toBe(2);
  });
});
