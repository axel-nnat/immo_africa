import {
  BedDouble,
  Building2,
  CalendarCheck,
  Car,
  Check,
  Droplets,
  Fuel,
  type LucideIcon,
  Route,
  Ruler,
  ShieldCheck,
  ShowerHead,
  Sofa,
  Zap,
} from "lucide-react";
import {
  availabilityLabel,
  ELECTRICITY_LABELS,
  floorLabel,
  plural,
  ROAD_LABELS,
  WATER_LABELS,
  type ListingDetails,
} from "@/lib/details";
import { capitalize } from "@/lib/listingOptions";
import { formatSurface } from "@/lib/format";

type Fact = { Icon: LucideIcon; label: string };

/** Les 6 informations que l'on cherche d'un coup d'œil, avec une icône chacune. */
export function keyFacts(details: ListingDetails, surface: number | null, availableFrom: string | null | undefined): Fact[] {
  const facts: Fact[] = [];
  if (details.bedrooms !== undefined) facts.push({ Icon: BedDouble, label: details.bedrooms === 0 ? "Sans chambre séparée" : plural(details.bedrooms, "chambre") });
  if (details.bathrooms !== undefined && details.bathrooms > 0) facts.push({ Icon: ShowerHead, label: plural(details.bathrooms, "douche") });
  const area = formatSurface(surface);
  if (area) facts.push({ Icon: Ruler, label: area });
  if (details.furnished !== undefined) facts.push({ Icon: Sofa, label: details.furnished ? "Meublé" : "Non meublé" });
  if (details.floor !== undefined) facts.push({ Icon: Building2, label: floorLabel(details.floor) });
  const availability = availabilityLabel(availableFrom);
  if (availability) facts.push({ Icon: CalendarCheck, label: availability });
  return facts;
}

/** Électricité, eau, groupe, gardien, parking, route, puis les équipements en plus. */
export function serviceFacts(details: ListingDetails, amenities: string[]): Fact[] {
  const facts: Fact[] = [];
  if (details.electricity) facts.push({ Icon: Zap, label: ELECTRICITY_LABELS[details.electricity] });
  if (details.water) facts.push({ Icon: Droplets, label: WATER_LABELS[details.water] });
  if (details.generator) facts.push({ Icon: Fuel, label: "Groupe électrogène" });
  if (details.guard) facts.push({ Icon: ShieldCheck, label: "Gardien" });
  if (details.parking) facts.push({ Icon: Car, label: "Parking" });
  if (details.road) facts.push({ Icon: Route, label: ROAD_LABELS[details.road] });
  for (const amenity of amenities) facts.push({ Icon: Check, label: capitalize(amenity) });
  return facts;
}

export function FactGrid({ facts, columns = "sm:grid-cols-3" }: { facts: Fact[]; columns?: string }) {
  return (
    <ul className={`grid grid-cols-2 gap-x-4 gap-y-3 ${columns}`}>
      {facts.map(({ Icon, label }) => (
        <li key={label} className="flex items-center gap-2.5 text-[15px]">
          <span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-forest-tint text-forest">
            <Icon aria-hidden="true" size={18} />
          </span>
          {label}
        </li>
      ))}
    </ul>
  );
}
