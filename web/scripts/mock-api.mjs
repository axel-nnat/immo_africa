import { createServer } from "node:http";

const listings = Array.from({ length: 51 }, (_, index) => {
  const id = index + 1;
  return {
    id,
    usage_class: "residential",
    property_type: "apartment",
    price_period: "month",
    title: `Appartement lumineux de test ${id}`,
    description: `Deux chambres près du marché central — annonce ${id}.`,
    price: 125000 + id,
    charges: null,
    deposit_amount: null,
    surface_m2: 70,
    city: "Douala",
    neighborhood: "Akwa",
    landmark: "Face au marché central",
    display_location: "Face au marché central, Akwa, Douala",
    lat: null,
    lng: null,
    amenities: ["Eau courante"],
    photo_urls: [],
    indice_immoafrica: null,
    published_at: "2026-10-01T10:00:00Z",
  };
});
const listingsById = new Map(listings.map((listing) => [String(listing.id), listing]));
const searchResults = listings.map((listing) => ({
  id: listing.id,
  usage_class: listing.usage_class,
  usage_class_label: "Résidentiel",
  property_type: listing.property_type,
  price_period: listing.price_period,
  price_period_label: "par mois",
  title: listing.title,
  excerpt: listing.description,
  price: listing.price,
  surface_m2: listing.surface_m2,
  city: listing.city,
  neighborhood: listing.neighborhood,
  landmark: listing.landmark,
  amenities: listing.amenities,
  indice_immoafrica: null,
  is_boosted: false,
  lat: null,
  lng: null,
  thumbnail_url: null,
}));

const server = createServer((request, response) => {
  response.setHeader("Content-Type", "application/json; charset=utf-8");
  if (request.url?.startsWith("/api/v1/search")) {
    response.end(JSON.stringify({
      success: true,
      message: null,
      data: {
        mode: "filtered",
        usage_class: "residential",
        results: searchResults,
        pagination: { page: 1, per_page: 51, total: 51, total_pages: 1 },
        facets: {},
      },
      errors: null,
    }));
    return;
  }
  const listingMatch = request.url?.match(/^\/api\/v1\/listings\/(\d+)$/);
  const listing = listingMatch ? listingsById.get(listingMatch[1]) : undefined;
  if (listing) {
    response.end(JSON.stringify({ success: true, message: null, data: listing, errors: null }));
    return;
  }
  if (request.url?.match(/^\/api\/v1\/listings\/\d+\/inspection$/)) {
    response.end(JSON.stringify({
      success: true,
      message: null,
      data: { category_scores: {}, final_index: null, risk_flags: [], inspected_at: null },
      errors: null,
    }));
    return;
  }
  response.statusCode = 404;
  response.end(JSON.stringify({ success: false, message: "Introuvable", data: null, errors: null }));
});

server.listen(8001, "127.0.0.1");

for (const signal of ["SIGINT", "SIGTERM"]) {
  process.on(signal, () => server.close(() => process.exit(0)));
}
