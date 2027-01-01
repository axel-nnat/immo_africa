import type { SearchCriteria, SearchResponse } from "./types";

export const API_BASE_URL = process.env.API_BASE_URL ?? "http://localhost:8000";
export const PUBLIC_API_BASE_URL =
  process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000";

export class SearchApiError extends Error {
  constructor(message: string, public readonly status: number) {
    super(message);
    this.name = "SearchApiError";
  }
}

function buildQueryString(criteria: SearchCriteria): string {
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(criteria)) {
    if (value === undefined || value === null || value === "") continue;
    if (Array.isArray(value)) {
      value.forEach((item) => params.append(`${key}[]`, String(item)));
      continue;
    }
    // L'API (Laravel) lit « 1 » / « 0 » pour les cases à cocher.
    params.set(key, typeof value === "boolean" ? (value ? "1" : "0") : String(value));
  }
  return params.toString();
}

export async function searchListings(criteria: SearchCriteria): Promise<SearchResponse> {
  const query = buildQueryString(criteria);
  const url = `${API_BASE_URL}/api/v1/search${query ? `?${query}` : ""}`;
  const response = await fetch(url, { cache: "no-store" });
  if (!response.ok) {
    throw new SearchApiError(`La recherche a échoué (HTTP ${response.status}).`, response.status);
  }
  const body = await response.json();
  return body.data as SearchResponse;
}
