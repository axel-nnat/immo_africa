import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { SessionUser } from "@/lib/session/types";
import { SiteHeader } from "./SiteHeader";

const push = vi.fn();
let sessionUser: Partial<SessionUser> | null = null;

vi.mock("next/navigation", () => ({ usePathname: () => "/", useRouter: () => ({ push }) }));
vi.mock("./SessionProvider", () => ({ useSession: () => ({ user: sessionUser, ready: true }) }));

beforeEach(() => {
  push.mockReset();
  sessionUser = null;
});

afterEach(() => {
  cleanup();
  vi.useRealTimers();
});

function tapLogo(times: number) {
  const logo = screen.getByRole("link", { name: "ImmoAfrica" });
  for (let index = 0; index < times; index += 1) fireEvent.click(logo);
}

describe("accès caché à l'espace équipe", () => {
  it("ouvre la connexion de l'équipe après 5 touches rapides sur le logo", () => {
    render(<SiteHeader />);
    tapLogo(4);
    expect(push).not.toHaveBeenCalled();
    tapLogo(1);
    expect(push).toHaveBeenCalledWith("/admin/connexion");
  });

  it("mène directement aux demandes de contact quand l'administrateur est connecté", () => {
    sessionUser = { id: 1, role: "admin" };
    render(<SiteHeader />);
    tapLogo(5);
    expect(push).toHaveBeenCalledWith("/admin/contacts");
  });

  it("accepte des touches lentes, à une seconde d'intervalle", () => {
    vi.useFakeTimers();
    render(<SiteHeader />);
    for (let index = 0; index < 5; index += 1) {
      tapLogo(1);
      vi.advanceTimersByTime(1000);
    }
    expect(push).toHaveBeenCalledWith("/admin/connexion");
  });

  it("ne compte pas des touches trop espacées", () => {
    vi.useFakeTimers();
    render(<SiteHeader />);
    tapLogo(3);
    vi.advanceTimersByTime(4000);
    tapLogo(2);
    expect(push).not.toHaveBeenCalled();
  });
});
