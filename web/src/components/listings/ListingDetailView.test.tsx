import { cleanup, render, screen } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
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

afterEach(cleanup);

describe("ListingDetailView", () => {
  it("puts the descriptive landmark before the neighborhood and city", () => {
    const { container } = render(<ListingDetailView detail={detail} inspection={null} />);
    const landmark = screen.getByText("Face pharmacie du Carrefour");
    const neighborhood = screen.getByText("Bonamoussadi, Douala");

    expect(landmark.compareDocumentPosition(neighborhood) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
    expect(container.textContent).toContain("Localisation indicative");
  });

  it("renders trust information and the inspection-coming message without moderation fields", () => {
    render(<ListingDetailView detail={detail} inspection={null} />);

    expect(screen.getByText("Inspection à venir")).toBeTruthy();
    expect(screen.getByText("250 000 FCFA")).toBeTruthy();
    expect(screen.getByText("Charges").nextElementSibling?.textContent).toContain("15 000 FCFA");
  });

  it("shows the six weighted inspection categories from the public inspection", () => {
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
    expect(screen.getByText("90 % · 20 %")).toBeTruthy();
    for (const [weight, count] of [[18, 1], [20, 1], [22, 1], [10, 2]]) {
      expect(screen.getAllByText(`Non évalué · ${weight} %`)).toHaveLength(count);
    }
  });
});
