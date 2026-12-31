import { describe, expect, it } from "vitest";
import { normalizeSiteSettings } from "./siteSettings";

const fallback = {
  contact_whatsapp: "+237688000000",
  contact_phone: "+237688000000",
  contact_email: null,
  facebook_url: null,
  instagram_url: null,
  tiktok_url: null,
};

describe("réglages du site", () => {
  it("prend le numéro choisi par l'équipe et l'utilise aussi pour les appels par défaut", () => {
    const settings = normalizeSiteSettings({ contact_whatsapp: "+237677112233" }, fallback);
    expect(settings.contact_whatsapp).toBe("+237677112233");
    expect(settings.contact_phone).toBe("+237677112233");
  });

  it("garde le numéro de secours et écarte les liens non sûrs", () => {
    const settings = normalizeSiteSettings({ contact_whatsapp: "n'importe quoi", facebook_url: "javascript:alert(1)", contact_email: "pas-un-email" }, fallback);
    expect(settings.contact_whatsapp).toBe("+237688000000");
    expect(settings.facebook_url).toBeNull();
    expect(settings.contact_email).toBeNull();
  });
});
