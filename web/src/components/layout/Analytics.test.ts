import { describe, expect, it } from "vitest";
import { dailyVisitorId, describeLink } from "./Analytics";

function anchor(href: string, text = "Lien"): HTMLAnchorElement {
  const element = document.createElement("a");
  element.setAttribute("href", href);
  element.textContent = text;
  return element;
}

describe("statistiques de visite", () => {
  it("garde le même identifiant pendant la journée", () => {
    const store = new Map<string, string>();
    const storage = { getItem: (key: string) => store.get(key) ?? null, setItem: (key: string, value: string) => void store.set(key, value) };
    const first = dailyVisitorId(storage);
    expect(first).toMatch(/^[a-f0-9-]{36}$/);
    expect(dailyVisitorId(storage)).toBe(first);
    store.set("immoafrica_visiteur", JSON.stringify({ id: first, day: "2000-01-01" }));
    expect(dailyVisitorId(storage)).not.toBe(first);
  });

  it("ne garde ni le numéro ni le message des liens WhatsApp et téléphone", () => {
    const origin = "https://site.test";
    expect(describeLink(anchor("https://wa.me/237600000000?text=Bonjour", " Écrire  sur WhatsApp "), origin)).toEqual({
      kind: "whatsapp",
      target: "WhatsApp",
      label: "Écrire sur WhatsApp",
    });
    expect(describeLink(anchor("tel:+237600000000", "Appeler"), origin)).toMatchObject({ kind: "phone", target: "Appel" });
    expect(describeLink(anchor("/recherche?city=Douala", "Douala"), origin)).toMatchObject({ kind: "internal", target: "/recherche?city=Douala" });
    expect(describeLink(anchor("https://facebook.com/immoafrica"), origin)).toMatchObject({ kind: "external", target: "facebook.com/immoafrica" });
  });
});
