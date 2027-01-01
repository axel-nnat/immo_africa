"use client";

import { Minus, Plus } from "lucide-react";
import { ChoiceChip } from "@/components/primitives";
import { ELECTRICITY_LABELS, floorLabel, ROAD_LABELS, WATER_LABELS, type ListingDetails } from "@/lib/details";
import { AMENITIES, capitalize } from "@/lib/listingOptions";

/** Compteur − 2 + : plus rapide qu'un champ à taper sur téléphone. */
function Stepper({ label, value, onChange, max = 20 }: { label: string; value: number | undefined; onChange: (value: number | undefined) => void; max?: number }) {
  const current = value ?? 0;
  return (
    <div className="flex flex-col gap-1.5">
      <span className="text-[15px] font-semibold">{label}</span>
      <div className="flex items-center gap-2">
        <button
          type="button"
          aria-label={`${label} : un de moins`}
          disabled={value === undefined || current <= 0}
          onClick={() => onChange(current - 1)}
          className="grid h-11 w-11 place-items-center rounded-full border border-control disabled:opacity-40"
        >
          <Minus aria-hidden="true" size={18} />
        </button>
        <output aria-live="polite" className="min-w-10 text-center font-mono text-lg font-semibold">
          {value === undefined ? "–" : value}
        </output>
        <button
          type="button"
          aria-label={`${label} : un de plus`}
          disabled={current >= max}
          onClick={() => onChange(value === undefined ? 1 : current + 1)}
          className="grid h-11 w-11 place-items-center rounded-full border border-control disabled:opacity-40"
        >
          <Plus aria-hidden="true" size={18} />
        </button>
      </div>
    </div>
  );
}

function selectValue<T extends string>(value: string, allowed: Record<T, string>): T | undefined {
  return value in allowed ? (value as T) : undefined;
}

/** Chambres, douches, meublé, étage : en haut du formulaire, ce que les visiteurs regardent en premier. */
export function RoomFields({ details, onChange, withRooms }: { details: ListingDetails; onChange: (details: ListingDetails) => void; withRooms: boolean }) {
  const set = (changes: Partial<ListingDetails>) => onChange({ ...details, ...changes });
  return (
    <div className="flex flex-col gap-4">
      {withRooms && (
        <div className="flex flex-wrap gap-x-8 gap-y-4">
          <Stepper label="Chambres" value={details.bedrooms} onChange={(bedrooms) => set({ bedrooms })} />
          <Stepper label="Douches" value={details.bathrooms} onChange={(bathrooms) => set({ bathrooms })} />
        </div>
      )}
      <div className="flex flex-wrap items-end gap-x-6 gap-y-4">
        <div className="flex flex-col gap-1.5">
          <span className="text-[15px] font-semibold">Meublé ?</span>
          <div role="group" aria-label="Meublé" className="flex gap-2">
            <ChoiceChip active={details.furnished === true} onClick={() => set({ furnished: details.furnished === true ? undefined : true })}>
              Oui
            </ChoiceChip>
            <ChoiceChip active={details.furnished === false} onClick={() => set({ furnished: details.furnished === false ? undefined : false })}>
              Non
            </ChoiceChip>
          </div>
        </div>
        <label className="field min-w-[180px]">
          Étage
          <select
            className="control"
            value={details.floor ?? ""}
            onChange={(event) => set({ floor: event.target.value === "" ? undefined : Number(event.target.value) })}
          >
            <option value="">Non précisé</option>
            {Array.from({ length: 11 }, (_, floor) => (
              <option key={floor} value={floor}>
                {floorLabel(floor)}
              </option>
            ))}
          </select>
        </label>
      </div>
    </div>
  );
}

/** Électricité, eau, route, et les équipements à cocher. */
export function ServiceFields({
  details,
  amenities,
  onChange,
}: {
  details: ListingDetails;
  amenities: string[];
  onChange: (changes: { details?: ListingDetails; amenities?: string[] }) => void;
}) {
  const set = (changes: Partial<ListingDetails>) => onChange({ details: { ...details, ...changes } });
  const toggles = [
    ["generator", "Groupe électrogène"],
    ["guard", "Gardien"],
    ["parking", "Parking"],
  ] as const;

  return (
    <fieldset className="flex flex-col gap-4">
      <legend className="pb-1 text-[15px] font-semibold">Services et équipements</legend>
      <div className="grid gap-4 sm:grid-cols-3">
        <label className="field">
          Électricité
          <select className="control" value={details.electricity ?? ""} onChange={(event) => set({ electricity: selectValue(event.target.value, ELECTRICITY_LABELS) })}>
            <option value="">Non précisé</option>
            {Object.entries(ELECTRICITY_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>
        <label className="field">
          Eau
          <select className="control" value={details.water ?? ""} onChange={(event) => set({ water: selectValue(event.target.value, WATER_LABELS) })}>
            <option value="">Non précisé</option>
            {Object.entries(WATER_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>
        <label className="field">
          Accès
          <select className="control" value={details.road ?? ""} onChange={(event) => set({ road: selectValue(event.target.value, ROAD_LABELS) })}>
            <option value="">Non précisé</option>
            {Object.entries(ROAD_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </select>
        </label>
      </div>
      <div role="group" aria-label="Équipements" className="flex flex-wrap gap-2">
        {toggles.map(([key, label]) => (
          <ChoiceChip key={key} active={details[key] === true} onClick={() => set({ [key]: details[key] === true ? undefined : true })}>
            {label}
          </ChoiceChip>
        ))}
        {[...new Set([...AMENITIES, ...amenities])].map((amenity) => {
          const active = amenities.includes(amenity);
          return (
            <ChoiceChip
              key={amenity}
              active={active}
              onClick={() => onChange({ amenities: active ? amenities.filter((item) => item !== amenity) : [...amenities, amenity] })}
            >
              {capitalize(amenity)}
            </ChoiceChip>
          );
        })}
      </div>
    </fieldset>
  );
}
