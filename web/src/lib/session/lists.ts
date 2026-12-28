import { apiFetch } from "./server";

/** Une page d'une liste { data, meta.last_page } ; null si le service ne répond pas. */
export async function loadList<T>(path: string, token: string, page: number): Promise<{ items: T[]; lastPage: number } | null> {
  try {
    const response = await apiFetch(`${path}?page=${page}`, token);
    if (!response.ok) return null;
    const body = (await response.json()) as { data: T[]; meta: { last_page: number } };
    return { items: body.data, lastPage: body.meta.last_page };
  } catch {
    return null;
  }
}

/** Le contenu de `data` ; null si le service ne répond pas. */
export async function loadData<T>(path: string, token: string): Promise<T | null> {
  try {
    const response = await apiFetch(path, token);
    return response.ok ? ((await response.json()) as { data: T }).data : null;
  } catch {
    return null;
  }
}
