import { PUBLIC_API_BASE_URL } from "@/lib/api";

export class ApiError extends Error {
  constructor(message: string, public readonly status: number) {
    super(message);
    this.name = "ApiError";
  }
}

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function errorMessage(payload: unknown, status: number): string {
  if (status === 401) return "Votre session a expiré. Reconnectez-vous.";
  if (status === 413) return "Ce fichier est trop lourd.";
  // Textes par défaut de Laravel, en anglais.
  if (isRecord(payload) && payload.message === "Too Many Attempts.") return "Trop de tentatives. Attendez un peu, puis réessayez.";
  if (isRecord(payload) && payload.message === "Server Error") return "Une erreur est survenue. Réessayez dans quelques instants.";
  if (isRecord(payload)) {
    if (isRecord(payload.errors)) {
      const first = Object.values(payload.errors).flat()[0];
      if (typeof first === "string") return first;
    }
    // Format propre aux dossiers de location : { error: { code, message } }.
    if (isRecord(payload.error) && typeof payload.error.message === "string") return payload.error.message;
    if (typeof payload.message === "string" && payload.message !== "") return payload.message;
  }
  return "Une erreur est survenue. Réessayez dans quelques instants.";
}

async function send<T>(url: string, method: string, body?: object | FormData, headers?: Record<string, string>): Promise<T> {
  const isForm = body instanceof FormData;
  let response: Response;
  try {
    response = await fetch(url, {
      method,
      cache: "no-store",
      headers: {
        Accept: "application/json",
        ...(body && !isForm ? { "Content-Type": "application/json" } : {}),
        ...headers,
      },
      ...(body ? { body: isForm ? body : JSON.stringify(body) } : {}),
    });
  } catch {
    throw new ApiError("Connexion impossible. Vérifiez votre réseau et réessayez.", 0);
  }
  const payload: unknown = await response.json().catch(() => null);
  if (!response.ok) throw new ApiError(errorMessage(payload, response.status), response.status);
  if (payload === null) throw new ApiError("La réponse reçue est invalide.", response.status);
  // La plupart des réponses sont enveloppées ({ success, data }) ; la messagerie ne l'est pas.
  return (isRecord(payload) && "success" in payload ? payload.data : payload) as T;
}

/** Requête avec la session de l'utilisateur. */
export function apiRequest<T>(
  path: string,
  method = "GET",
  body?: object | FormData,
  headers?: Record<string, string>,
): Promise<T> {
  return send<T>(`/api/backend${path}`, method, body, headers);
}

/** Connexion : appelée directement, pour que les limites par adresse IP de l'API visent le bon visiteur. */
export function publicApiRequest<T>(path: string, body: object): Promise<T> {
  return send<T>(`${PUBLIC_API_BASE_URL}/api/v1${path}`, "POST", body);
}
