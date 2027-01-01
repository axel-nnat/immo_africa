"use client";

import { Building, Cross, Fuel, GraduationCap, Landmark, type LucideIcon, ShoppingBasket, Store } from "lucide-react";
import { useEffect, useState } from "react";
import { PUBLIC_API_BASE_URL } from "@/lib/api";

interface Place {
  category: string;
  label: string;
  name: string | null;
  distance_m: number;
}

const ICONS: Record<string, LucideIcon> = {
  school: GraduationCap,
  pharmacy: Cross,
  hospital: Building,
  marketplace: ShoppingBasket,
  supermarket: Store,
  bank: Landmark,
  fuel: Fuel,
};

/** « 350 m » ou « 1,2 km », et le temps à pied (environ 80 m par minute). */
export function distanceLabel(meters: number): string {
  const distance = meters < 1000 ? `${Math.max(10, Math.round(meters / 10) * 10)} m` : `${(meters / 1000).toFixed(1).replace(".", ",")} km`;
  const minutes = Math.max(1, Math.round(meters / 80));
  return `${distance} · ${minutes} min à pied`;
}

/** Lieux utiles les plus proches (OpenStreetMap), chargés après la page. */
export function NearbyPlaces({ listingId }: { listingId: number }) {
  const [places, setPlaces] = useState<Place[] | null>(null);

  useEffect(() => {
    let active = true;
    fetch(`${PUBLIC_API_BASE_URL}/api/v1/listings/${listingId}/nearby`, { headers: { Accept: "application/json" } })
      .then((response) => (response.ok ? response.json() : null))
      .then((body: { data?: { places?: Place[] } } | null) => {
        if (active) setPlaces(Array.isArray(body?.data?.places) ? body.data.places : []);
      })
      .catch(() => active && setPlaces([]));
    return () => {
      active = false;
    };
  }, [listingId]);

  // Rien à montrer (quartier peu renseigné sur la carte, ou service indisponible) : le bloc n'apparaît pas.
  if (!places || places.length === 0) return null;

  return (
    <section aria-labelledby="proximite" className="card flex flex-col gap-4 p-6">
      <div className="flex flex-col gap-1">
        <h2 id="proximite" className="font-serif text-xl font-semibold">
          À proximité
        </h2>
        <p className="text-sm text-ink-soft">Distances à vol d’oiseau depuis le quartier, d’après OpenStreetMap.</p>
      </div>
      <ul className="grid gap-3 sm:grid-cols-2">
        {places.map((place) => {
          const Icon = ICONS[place.category] ?? Building;
          return (
            <li key={place.category} className="flex items-start gap-2.5">
              <span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-sand text-sand-ink">
                <Icon aria-hidden="true" size={18} />
              </span>
              <span className="flex min-w-0 flex-col">
                <span className="text-[15px] font-medium">{place.name ?? place.label}</span>
                <span className="text-sm text-ink-soft">
                  {place.name ? `${place.label} · ` : ""}
                  {distanceLabel(place.distance_m)}
                </span>
              </span>
            </li>
          );
        })}
      </ul>
    </section>
  );
}
