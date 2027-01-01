export type UsageClass = "residential" | "business" | "event";

export interface ListingSearchResult {
  id: number;
  usage_class: UsageClass;
  usage_class_label: string | null;
  property_type: string | null;
  price_period: "month" | "day" | "one_time" | null;
  price_period_label: string | null;
  title: string | null;
  excerpt: string | null;
  price: number | null;
  surface_m2: number | null;
  city: string | null;
  neighborhood: string | null;
  landmark: string | null;
  amenities: string[];
  indice_immoafrica: number | null;
  is_boosted: boolean;
  lat: number | null;
  lng: number | null;
  thumbnail_url: string | null;
  bedrooms?: number | null;
  furnished?: boolean;
  /** Visite virtuelle 360° disponible : notre point fort, mis en avant partout. */
  has_tour?: boolean;
  is_new?: boolean;
  price_lowered?: boolean;
}

export interface SearchPagination {
  page: number;
  per_page: number;
  total: number;
  total_pages: number;
}

export interface FilteredSearchResponse {
  mode: "filtered";
  usage_class: UsageClass;
  results: ListingSearchResult[];
  pagination: SearchPagination;
  facets: Record<string, Record<string, number>>;
}

export interface GroupedSearchResponse {
  mode: "grouped";
  grouped_by_usage_class: Record<UsageClass, { results: ListingSearchResult[]; total: number }>;
  per_group: number;
}

export type SearchResponse = FilteredSearchResponse | GroupedSearchResponse;

export function isGroupedResponse(response: SearchResponse): response is GroupedSearchResponse {
  return response.mode === "grouped";
}

export interface SearchCriteria {
  q?: string;
  usage_class?: UsageClass;
  property_type?: string;
  price_period?: "month" | "day" | "one_time";
  city?: string;
  neighborhood?: string;
  price_min?: number;
  price_max?: number;
  surface_min?: number;
  surface_max?: number;
  amenities?: string[];
  bedrooms_min?: number;
  furnished?: boolean;
  has_tour?: boolean;
  lat?: number;
  lng?: number;
  radius_km?: number;
  sort?: "relevance" | "price_asc" | "price_desc" | "date_desc" | "distance_asc";
  page?: number;
  per_page?: number;
  per_group?: number;
}
