import { cleanup, fireEvent, render, screen, within } from "@testing-library/react";
import { afterEach, beforeAll, describe, expect, it, vi } from "vitest";
import { VirtualTour } from "./VirtualTour";

vi.mock("./TourViewer", () => ({
  TourVisitViewer: ({ currentId }: { currentId: string }) => <div data-testid="lecteur">{currentId}</div>,
}));

beforeAll(() => {
  // jsdom ne gère pas <dialog>.
  HTMLDialogElement.prototype.showModal = function showModal(this: HTMLDialogElement) {
    this.setAttribute("open", "");
  };
  HTMLDialogElement.prototype.close = function close(this: HTMLDialogElement) {
    this.removeAttribute("open");
  };
});

afterEach(cleanup);

const ROOMS = [
  { id: "a", room: "Salon", url: "https://img.test/a.webp", preview_url: "https://img.test/a.jpg", yaw: 0, links: [] },
  { id: "b", room: "Cuisine", url: "https://img.test/b.webp", preview_url: "https://img.test/b.jpg", yaw: 0, links: [] },
];

describe("bloc visite 360°", () => {
  it("ne charge le lecteur qu'au toucher, sur la pièce choisie", () => {
    render(<VirtualTour panoramas={ROOMS} title="Studio" />);
    expect(screen.queryByTestId("lecteur")).toBeNull();
    expect(screen.getByText(/2 pièces à explorer/)).toBeTruthy();

    fireEvent.click(within(screen.getByRole("list", { name: "Pièces de la visite" })).getByRole("button", { name: /Cuisine/ }));
    expect(screen.getByTestId("lecteur").textContent).toBe("b");

    fireEvent.click(within(screen.getByRole("navigation", { name: "Changer de pièce" })).getByRole("button", { name: "Salon" }));
    expect(screen.getByTestId("lecteur").textContent).toBe("a");
  });

  it("n'affiche rien sans pièce", () => {
    const { container } = render(<VirtualTour panoramas={[]} title="Studio" />);
    expect(container.innerHTML).toBe("");
  });
});
