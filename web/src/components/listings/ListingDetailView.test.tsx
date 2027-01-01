import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { SessionProvider } from "@/components/layout/SessionProvider";
import { ListingDetailView } from "./ListingDetailView";
import type { ListingDetail } from "@/lib/api/listings";

const detail: ListingDetail = {
  id: 7,
  usage_class: "residential",
  property_type: "appartement",
  price_period: "month",
  title: "Appartement lumineux",
  description: "Deux chambres et un séjour.",
  price: 250_000,
  charges: 15_000,
  deposit_amount: 500_000,
  surface_m2: 80,
  city: "Douala",
  neighborhood: "Bonamoussadi",
  landmark: "Face pharmacie du Carrefour",
  display_location: "Face pharmacie du Carrefour, Bonamoussadi, Douala",
  lat: null,
  lng: null,
  amenities: ["Parking", "Eau courante"],
  photo_urls: ["https://img.test/medium.jpg"],
  indice_immoafrica: 82,
  published_at: "2026-10-04T10:00:00Z",
};

vi.mock("next/navigation", () => ({ useRouter: () => ({ push: vi.fn() }) }));
// Les lieux proches se chargent à part (OpenStreetMap) : hors sujet ici.
vi.mock("./NearbyPlaces", () => ({ NearbyPlaces: () => null }));
// Ces tests couvrent le parcours complet ; le mode lancement a ses propres tests.
vi.mock("@/lib/launch", async (importOriginal) => ({ ...(await importOriginal<typeof import("@/lib/launch")>()), LAUNCH_MODE: false }));

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

describe("ListingDetailView", () => {
  it("puts the descriptive landmark before the neighborhood and city", () => {
    render(<ListingDetailView detail={detail} inspection={null} />);
    const landmark = screen.getByText("Face pharmacie du Carrefour");
    const neighborhood = screen.getByText("Bonamoussadi, Douala");

    expect(landmark.compareDocumentPosition(neighborhood) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
  });

  it("renders trust information and the inspection-coming message without moderation fields", () => {
    render(<ListingDetailView detail={detail} inspection={null} />);

    expect(screen.getByText("Aucun inspecteur n’a encore visité ce bien.")).toBeTruthy();
    expect(screen.getByText("Charges : 15 000 FCFA par mois")).toBeTruthy();
    // 250 000 de loyer + 15 000 de charges + 500 000 de caution + 3 500 de frais (dossier et bail)
    expect(screen.getByText("Total").nextElementSibling?.textContent).toBe("768 500 FCFA");
  });

  it("shows the six inspection categories from the public inspection", () => {
    render(
      <ListingDetailView
        detail={detail}
        inspection={{
          category_scores: { emplacement_quartier: 90 },
          final_index: 82,
          inspection_notes: [{ category: "securite", description: "Vérifier le portail." }],
          inspected_at: "2026-10-04T10:00:00Z",
        }}
      />,
    );

    expect(screen.getByText("82")).toBeTruthy();
    expect(screen.getByText("Emplacement et quartier")).toBeTruthy();
    expect(screen.getByText("Sécurité et surveillance")).toBeTruthy();
    expect(screen.getByText("Vérifier le portail.")).toBeTruthy();
    expect(screen.getByText("90/100")).toBeTruthy();
    expect(screen.getAllByText("Non évalué")).toHaveLength(5);
  });

  const published = { ...detail, owner_id: 5, owner: { display_name: "Mireille N.", identity_verified: true } };

  function renderAs(user: object | null, extra: Response[] = []) {
    const fetchMock = vi.fn().mockResolvedValueOnce(Response.json({ user }));
    extra.forEach((response) => fetchMock.mockResolvedValueOnce(response));
    vi.stubGlobal("fetch", fetchMock);
    render(
      <SessionProvider>
        <ListingDetailView detail={published} inspection={null} />
      </SessionProvider>,
    );
    return fetchMock;
  }

  it("asks a visitor to sign in before writing to the owner, then come back", async () => {
    renderAs(null);
    const link = await screen.findByRole("link", { name: "Poser une question" });
    expect(link.getAttribute("href")).toBe("/connexion?next=%2Fannonce%2F7");
    expect(screen.getByText("Identité confirmée")).toBeTruthy();
  });

  it("offers the owner to edit instead of writing to themselves", async () => {
    renderAs({ id: 5, role: "owner" });
    expect((await screen.findByRole("link", { name: "Modifier mon annonce" })).getAttribute("href")).toBe("/publier/7");
  });

  it("opens the conversation then sends the question", async () => {
    const fetchMock = renderAs({ id: 9, role: "seeker" }, [Response.json({ id: 31 }), Response.json({ id: 1 })]);
    await waitFor(() => expect((screen.getByRole("button", { name: "Poser une question" }) as HTMLButtonElement).disabled).toBe(false));
    fireEvent.click(screen.getByRole("button", { name: "Poser une question" }));
    fireEvent.change(screen.getByLabelText("Votre question"), { target: { value: "Y a-t-il un parking ?" } });
    fireEvent.click(screen.getByRole("button", { name: "Envoyer au propriétaire" }));

    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    expect(fetchMock.mock.calls[1][0]).toBe("/api/backend/conversations");
    expect(JSON.parse(fetchMock.mock.calls[1][1].body)).toEqual({ listing_id: 7, recipient_id: 5 });
    expect(fetchMock.mock.calls[2][0]).toBe("/api/backend/conversations/31/messages");
    expect(JSON.parse(fetchMock.mock.calls[2][1].body)).toEqual({ type: "text", content: "Y a-t-il un parking ?" });
  });
});
