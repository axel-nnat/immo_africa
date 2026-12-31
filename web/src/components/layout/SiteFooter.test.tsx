import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import { defaultSiteSettings } from "@/lib/siteSettings";
import { SiteFooter } from "./SiteFooter";

afterEach(cleanup);

describe("pied de page", () => {
  it("propose la recherche par usage et par ville", () => {
    render(<SiteFooter />);
    expect(screen.getByRole("link", { name: "Logements" }).getAttribute("href")).toBe("/recherche?usage_class=residential");
    expect(screen.getByRole("link", { name: "Salles de réception" }).getAttribute("href")).toBe("/recherche?usage_class=event");
    expect(screen.getByRole("link", { name: "Douala" }).getAttribute("href")).toBe("/recherche?city=Douala");
  });

  it("mène aux pages des propriétaires et à l'espace équipe", () => {
    render(<SiteFooter />);
    expect(screen.getByRole("link", { name: "Proposer mon bien" }).getAttribute("href")).toBe("/proposer-un-bien");
    expect(screen.getByRole("link", { name: "Qui sommes-nous ?" }).getAttribute("href")).toBe("/a-propos");
    expect(screen.getByRole("link", { name: "Espace équipe" }).getAttribute("href")).toBe("/admin/connexion");
    expect(screen.getByText(/Tous droits réservés/)).toBeTruthy();
  });

  it("affiche les coordonnées et réseaux choisis dans l'administration", () => {
    render(
      <SiteFooter
        settings={{
          ...defaultSiteSettings(),
          contact_whatsapp: "+237677112233",
          contact_phone: "+237699000000",
          contact_email: "contact@exemple.cm",
          facebook_url: "https://facebook.com/immoafrica",
        }}
      />,
    );
    expect(screen.getByRole("link", { name: /WhatsApp/ }).getAttribute("href")).toContain("https://wa.me/237677112233");
    expect(screen.getByRole("link", { name: "+237 6 99 00 00 00" }).getAttribute("href")).toBe("tel:+237699000000");
    expect(screen.getByRole("link", { name: "contact@exemple.cm" }).getAttribute("href")).toBe("mailto:contact@exemple.cm");
    expect(screen.getByRole("link", { name: "ImmoAfrica sur Facebook" })).toBeTruthy();
    expect(screen.queryByRole("link", { name: "ImmoAfrica sur TikTok" })).toBeNull();
  });
});
