import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { PhotoGallery } from "./PhotoGallery";
import { MobileContactBar } from "./MobileContactBar";

// Rendu lourd (carrousel 3D) : marge quand la machine est chargée.
vi.setConfig({ testTimeout: 15000 });

afterEach(cleanup);

const URLS = ["https://img.test/1.jpg", "https://img.test/2.jpg", "https://img.test/3.jpg"];

describe("galerie de photos", () => {
  it("affiche le compteur et passe à la photo suivante, en boucle", () => {
    render(<PhotoGallery urls={URLS} title="Studio" />);
    expect(screen.getAllByText("1 / 3").length).toBeGreaterThan(0);
    fireEvent.click(screen.getAllByRole("button", { name: "Photo suivante" })[0]);
    expect(screen.getAllByText("2 / 3").length).toBeGreaterThan(0);
    fireEvent.click(screen.getAllByRole("button", { name: "Photo précédente" })[0]);
    fireEvent.click(screen.getAllByRole("button", { name: "Photo précédente" })[0]);
    expect(screen.getAllByText("3 / 3").length).toBeGreaterThan(0);
  });

  it("donne un texte alternatif à chaque photo", () => {
    render(<PhotoGallery urls={URLS} title="Studio" />);
    expect(screen.getAllByAltText("Studio, photo 2 sur 3").length).toBeGreaterThan(0);
  });

  it("montre une illustration quand il n'y a aucune photo", () => {
    render(<PhotoGallery urls={[]} title="Studio" />);
    expect(screen.getByText("Aucune photo disponible")).toBeTruthy();
  });
});

describe("barre de contact mobile", () => {
  it("n'affiche rien tant que le numéro WhatsApp n'est pas configuré", () => {
    const { container } = render(<MobileContactBar price="85 000 FCFA/mois" whatsappMessage="Bonjour" />);
    expect(container.innerHTML).toBe("");
  });
});

describe("carrousel 3D", () => {
  it("place les photos voisines de chaque côté, en tournant", async () => {
    const { circularOffset, coverflowStyle } = await import("./PhotoGallery");
    expect(circularOffset(0, 0, 5)).toBe(0);
    expect(circularOffset(1, 0, 5)).toBe(1);
    expect(circularOffset(4, 0, 5)).toBe(-1);
    expect(coverflowStyle(0).transform).toContain("rotateY(0deg)");
    expect(coverflowStyle(1).transform).toContain("rotateY(-42deg)");
    expect(coverflowStyle(-1).transform).toContain("rotateY(42deg)");
    expect(coverflowStyle(3).opacity).toBe(0);
  });

  it("change de photo avec les flèches du clavier", () => {
    render(<PhotoGallery urls={URLS} title="Studio" />);
    const stage = screen.getByRole("group", { name: /Studio : photo 1 sur 3/ });
    fireEvent.keyDown(stage, { key: "ArrowRight" });
    expect(screen.getAllByText("2 / 3").length).toBeGreaterThan(0);
  });
});
