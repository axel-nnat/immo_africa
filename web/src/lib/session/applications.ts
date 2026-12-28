import { loadList } from "./lists";

/** Une page de dossiers ; null si le service ne répond pas. */
export async function loadApplications<T>(
  token: string,
  page: number,
  map: (value: T) => T,
): Promise<{ applications: T[]; lastPage: number } | null> {
  const result = await loadList<T>("/applications", token, page);
  return result && { applications: result.items.map(map), lastPage: result.lastPage };
}
