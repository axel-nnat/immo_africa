"use client";

import { useSyncExternalStore } from "react";

/**
 * Favoris du visiteur, gardés sur son téléphone (aucun compte nécessaire).
 */
const KEY = "immoafrica_favoris";
const EVENT = "immoafrica-favoris";
const MAX = 50;
const EMPTY: number[] = [];

let cache: { raw: string | null; ids: number[] } = { raw: null, ids: EMPTY };

export function readFavorites(): number[] {
  if (typeof window === "undefined") return EMPTY;
  let raw: string | null = null;
  try {
    raw = window.localStorage.getItem(KEY);
  } catch {
    return EMPTY;
  }
  if (raw === cache.raw) return cache.ids;
  let ids: number[] = EMPTY;
  try {
    const parsed: unknown = JSON.parse(raw ?? "[]");
    if (Array.isArray(parsed)) ids = parsed.filter((id): id is number => Number.isInteger(id) && id > 0).slice(0, MAX);
  } catch {
    ids = EMPTY;
  }
  cache = { raw, ids };
  return ids;
}

export function toggleFavorite(id: number): boolean {
  const current = readFavorites();
  const saved = current.includes(id);
  const next = saved ? current.filter((item) => item !== id) : [id, ...current].slice(0, MAX);
  try {
    window.localStorage.setItem(KEY, JSON.stringify(next));
  } catch {
    // Navigation privée : les favoris ne durent que le temps de la page.
  }
  window.dispatchEvent(new Event(EVENT));
  return !saved;
}

function subscribe(onChange: () => void) {
  window.addEventListener(EVENT, onChange);
  window.addEventListener("storage", onChange);
  return () => {
    window.removeEventListener(EVENT, onChange);
    window.removeEventListener("storage", onChange);
  };
}

export function useFavorites(): number[] {
  return useSyncExternalStore(subscribe, readFavorites, () => EMPTY);
}
