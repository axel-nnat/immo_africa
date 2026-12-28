"use client";

import { useRouter, useSearchParams } from "next/navigation";
import type { FormEvent } from "react";
import { ChoiceChip } from "@/components/primitives";
import { CITIES, USAGE_OPTIONS } from "@/lib/listingOptions";
import { formatFcfa } from "@/lib/format";

const BUDGETS = [50_000, 100_000, 200_000, 300_000, 500_000, 1_000_000];
const SORTS = [
  ["", "Pertinence"],
  ["price_asc", "Prix croissant"],
  ["price_desc", "Prix décroissant"],
  ["date_desc", "Plus récentes"],
];

export function SearchFilters() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const usage = searchParams.get("usage_class") ?? "";

  function update(changes: Record<string, string>) {
    const params = new URLSearchParams(searchParams);
    params.delete("page");
    for (const [key, value] of Object.entries(changes)) {
      if (value) params.set(key, value);
      else params.delete(key);
    }
    router.push(`/recherche?${params.toString()}`);
  }

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    update({ q: String(new FormData(event.currentTarget).get("q") ?? "").trim() });
  }

  const select = (name: string, label: string, options: string[][]) => {
    const current = searchParams.get(name) ?? "";
    // Une valeur venue de l'adresse mais absente de la liste reste visible.
    const all = options.some(([value]) => value === current) ? options : [...options, [current, current]];
    return (
      <label className="field">
        {label}
        <select className="control" value={current} onChange={(event) => update({ [name]: event.target.value })}>
          {all.map(([value, text]) => (
            <option key={value} value={value}>
              {text}
            </option>
          ))}
        </select>
      </label>
    );
  };

  return (
    <form onSubmit={submit} role="search" className="flex flex-col gap-4">
      <div role="group" aria-label="Type d’usage" className="flex flex-wrap gap-2">
        <ChoiceChip active={usage === ""} onClick={() => update({ usage_class: "", sort: "" })}>
          Tout
        </ChoiceChip>
        {USAGE_OPTIONS.map((option) => (
          <ChoiceChip key={option.value} active={usage === option.value} onClick={() => update({ usage_class: option.value })}>
            {option.label}
          </ChoiceChip>
        ))}
      </div>
      <div className="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto] lg:items-end">
        <label className="field">
          Repère, quartier ou mot-clé
          <input
            key={searchParams.get("q") ?? ""}
            className="control"
            type="search"
            name="q"
            defaultValue={searchParams.get("q") ?? ""}
            placeholder="Ex. : Deïdo"
          />
        </label>
        {select("city", "Ville", [["", "Toutes"], ...Object.keys(CITIES).map((city) => [city, city])])}
        {select("price_max", "Budget maximum", [["", "Sans limite"], ...BUDGETS.map((value) => [String(value), formatFcfa(value)])])}
        {/* L'API ne trie que les résultats d'un seul usage. */}
        {usage !== "" && select("sort", "Trier par", SORTS)}
        <button type="submit" className="btn btn-primary self-end">
          Rechercher
        </button>
      </div>
    </form>
  );
}
