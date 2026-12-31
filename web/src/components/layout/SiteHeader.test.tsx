import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { SessionUser } from "@/lib/session/types";
import { SiteHeader } from "./SiteHeader";

let sessionUser: Partial<SessionUser> | null = null;

vi.mock("next/navigation", () => ({ usePathname: () => "/" }));
vi.mock("./SessionProvider", () => ({ useSession: () => ({ user: sessionUser, ready: true }) }));

beforeEach(() => {
  sessionUser = null;
});

afterEach(cleanup);

describe("en-tête", () => {
  it("garde le logo comme simple lien vers l'accueil, même touché plusieurs fois", () => {
    render(<SiteHeader />);
    const logo = screen.getByRole("link", { name: "ImmoAfrica, accueil" });
    expect(logo.getAttribute("href")).toBe("/");
    for (let index = 0; index < 5; index += 1) {
      const click = new MouseEvent("click", { bubbles: true, cancelable: true });
      fireEvent(logo, click);
      expect(click.defaultPrevented).toBe(false);
    }
  });

  it("montre l'administration à l'équipe connectée", () => {
    sessionUser = { id: 1, role: "admin" };
    render(<SiteHeader />);
    expect(screen.getAllByRole("link", { name: "Tableau de bord" })[0].getAttribute("href")).toBe("/admin");
    expect(screen.getAllByRole("link", { name: "Réglages" })[0].getAttribute("href")).toBe("/admin/reglages");
  });
});
