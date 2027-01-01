"use client";

import { useRouter, useSearchParams } from "next/navigation";
import { Rotate3d, Search, SlidersHorizontal, Sofa } from "lucide-react";
import { useState, type FormEvent } from "react";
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
  // Sur téléphone, ville, budget et tri restent repliés derrière « Filtres » : les résultats arrivent plus vite.
  const [showMore, setShowMore] = useState(false);
  const activeFilters = ["city", "price_max", "bedrooms_min", "sort"].filter((key) => searchParams.get(key)).length;
  const hasTour = searchParams.get("has_tour") === "1";
  const furnished = searchParams.get("furnished") === "1";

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
      <div role="group" aria-label="Type d’usage" className="-mx-4 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        <ChoiceChip active={usage === ""} onClick={() => update({ usage_class: "", sort: "" })}>
          Tout
        </ChoiceChip>
        {USAGE_OPTIONS.map((option) => (
          <ChoiceChip key={option.value} active={usage === option.value} onClick={() => update({ usage_class: option.value })}>
            {option.label}
          </ChoiceChip>
        ))}
      </div>
      <div className="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto] lg:items-end">
        <div className="flex items-end gap-2 sm:contents">
          <label className="field flex-1">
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
          <button
            type="button"
            className="relative grid h-[46px] w-[46px] shrink-0 place-items-center rounded-[10px] border border-control bg-surface text-ink sm:hidden"
            aria-label={showMore ? "Masquer les filtres" : "Afficher les filtres"}
            aria-expanded={showMore}
            aria-controls="filtres-avances"
            onClick={() => setShowMore((value) => !value)}
          >
            <SlidersHorizontal aria-hidden="true" size={20} />
            {activeFilters > 0 && (
              <span className="absolute -right-1.5 -top-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-forest px-1 text-xs font-semibold text-white">
                {activeFilters}
              </span>
            )}
          </button>
        </div>
        <div id="filtres-avances" className={`${showMore ? "grid" : "hidden"} gap-3.5 sm:contents`}>
          {select("city", "Ville", [["", "Toutes"], ...Object.keys(CITIES).map((city) => [city, city])])}
          {select("price_max", "Budget maximum", [["", "Sans limite"], ...BUDGETS.map((value) => [String(value), formatFcfa(value)])])}
          {select("bedrooms_min", "Chambres", [["", "Peu importe"], ["1", "1 ou plus"], ["2", "2 ou plus"], ["3", "3 ou plus"], ["4", "4 ou plus"]])}
          {/* L'API ne trie que les résultats d'un seul usage. */}
          {usage !== "" && select("sort", "Trier par", SORTS)}
        </div>
        <button type="submit" className="btn btn-primary self-end">
          <Search aria-hidden="true" size={18} />
          Rechercher
        </button>
      </div>
      <div role="group" aria-label="Options" className="flex flex-wrap gap-2">
        <ChoiceChip active={hasTour} onClick={() => update({ has_tour: hasTour ? "" : "1" })}>
          <span className="inline-flex items-center gap-1.5">
            <Rotate3d aria-hidden="true" size={16} />
            Avec visite 360°
          </span>
        </ChoiceChip>
        <ChoiceChip active={furnished} onClick={() => update({ furnished: furnished ? "" : "1" })}>
          <span className="inline-flex items-center gap-1.5">
            <Sofa aria-hidden="true" size={16} />
            Meublé
          </span>
        </ChoiceChip>
      </div>
    </form>
  );
}
