"use client";

import { Search } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { ChoiceChip } from "@/components/primitives";
import { CITIES, USAGE_OPTIONS } from "@/lib/listingOptions";
import type { UsageClass } from "@/lib/types";

const LANDMARKS = ["Carrefour Kotto", "Rond-point Deïdo", "Marché Mokolo"];

export function HomeSearch() {
  const router = useRouter();
  const [usage, setUsage] = useState<UsageClass>("residential");

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const params = new URLSearchParams({ usage_class: usage });
    for (const key of ["q", "city"]) {
      const value = String(form.get(key) ?? "").trim();
      if (value) params.set(key, value);
    }
    router.push(`/recherche?${params.toString()}`);
  }

  return (
    <form onSubmit={submit} role="search" className="flex flex-col gap-4 rounded-[18px] border border-hairline bg-surface p-5 shadow-[0_8px_30px_rgba(20,92,70,0.08)]">
      <div role="group" aria-label="Type d’usage" className="-mx-5 flex gap-2 overflow-x-auto px-5 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        {USAGE_OPTIONS.map((option) => (
          <ChoiceChip key={option.value} active={usage === option.value} onClick={() => setUsage(option.value)}>
            {option.label}
          </ChoiceChip>
        ))}
      </div>
      <div className="grid gap-3.5 sm:grid-cols-[3fr_1fr_auto] sm:items-end">
        <label className="field">
          Repère ou quartier
          <input className="control" type="search" name="q" placeholder="Ex. : Carrefour Kotto" />
        </label>
        <label className="field">
          Ville
          <select className="control" name="city" defaultValue="">
            <option value="">Toutes</option>
            {Object.keys(CITIES).map((city) => (
              <option key={city}>{city}</option>
            ))}
          </select>
        </label>
        <button type="submit" className="btn btn-primary">
          <Search aria-hidden="true" size={18} />
          Rechercher
        </button>
      </div>
      <div className="flex flex-wrap items-center gap-x-[18px] gap-y-1 text-[15px]">
        <span className="text-ink-soft">Essayez :</span>
        {LANDMARKS.map((landmark) => (
          <Link key={landmark} href={`/recherche?q=${encodeURIComponent(landmark)}`} className="link inline-flex min-h-11 items-center">
            {landmark}
          </Link>
        ))}
      </div>
    </form>
  );
}
