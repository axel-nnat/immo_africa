import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { contactWhatsapp, whatsappLink } from "@/lib/launch";
import { LaunchContact } from "./LaunchContact";

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

describe("numéro WhatsApp de l'équipe", () => {
  it("accepte les écritures courantes d'un numéro camerounais", () => {
    expect(contactWhatsapp("+237688236237")).toBe("+237688236237");
    expect(contactWhatsapp("237 688 23 62 37")).toBe("+237688236237");
    expect(contactWhatsapp("688236237")).toBe("+237688236237");
  });

  it("ignore le repère laissé tant que le numéro n'est pas configuré", () => {
    expect(contactWhatsapp("whatsapp-a-configurer")).toBeNull();
    expect(whatsappLink("Bonjour", "whatsapp-a-configurer")).toBeNull();
  });

  it("prépare un lien wa.me avec le message encodé", () => {
    expect(whatsappLink("Bonjour, est-ce libre ?", "+237688236237")).toBe(
      "https://wa.me/237688236237?text=Bonjour%2C%20est-ce%20libre%20%3F",
    );
  });
});

describe("LaunchContact", () => {
  it("envoie une demande « Être rappelé » avec le numéro normalisé et l'annonce", async () => {
    const fetchMock = vi.fn().mockResolvedValue(
      new Response(JSON.stringify({ success: true, message: "Merci", data: null }), { status: 201 }),
    );
    vi.stubGlobal("fetch", fetchMock);

    render(<LaunchContact listingId={7} whatsappMessage="Bonjour" callbackTitle="Être rappelé" />);
    fireEvent.click(screen.getByRole("button", { name: "Être rappelé" }));
    fireEvent.change(screen.getByLabelText("Votre nom"), { target: { value: " Awa " } });
    fireEvent.change(screen.getByLabelText(/Votre numéro/), { target: { value: "6 90 00 00 11" } });
    fireEvent.click(screen.getByRole("button", { name: "Envoyer" }));

    await waitFor(() => expect(screen.getByText(/Nous vous rappelons très vite au \+237690000011/)).toBeTruthy());
    const [url, init] = fetchMock.mock.calls[0] as [string, RequestInit];
    expect(url).toMatch(/\/api\/v1\/contact-requests$/);
    expect(JSON.parse(String(init.body))).toMatchObject({ name: "Awa", phone: "+237690000011", listing_id: 7, website: "" });
  });

  it("refuse un numéro incomplet sans rien envoyer", () => {
    const fetchMock = vi.fn();
    vi.stubGlobal("fetch", fetchMock);

    render(<LaunchContact whatsappMessage="Bonjour" callbackTitle="Être rappelé" />);
    fireEvent.click(screen.getByRole("button", { name: "Être rappelé" }));
    fireEvent.change(screen.getByLabelText("Votre nom"), { target: { value: "Awa" } });
    fireEvent.change(screen.getByLabelText(/Votre numéro/), { target: { value: "6900" } });
    fireEvent.click(screen.getByRole("button", { name: "Envoyer" }));

    expect(screen.getByRole("alert").textContent).toContain("9 chiffres");
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
