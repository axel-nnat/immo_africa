"use client";

import { useMemo } from "react";
import { MapContainer, TileLayer, Marker, Popup, useMap } from "react-leaflet";
import MarkerClusterGroup from "react-leaflet-cluster";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import "leaflet.markercluster/dist/MarkerCluster.css";
import "leaflet.markercluster/dist/MarkerCluster.Default.css";
import type { ListingSearchResult, UsageClass } from "@/lib/types";
import { ListingCard } from "./ListingCard";

const DOUALA_CENTER: [number, number] = [4.0511, 9.7679];
const DEFAULT_ZOOM = 12;
const MARKER_COLORS: Record<UsageClass, string> = { residential: "#145C46", business: "#2B3A67", event: "#C98A2B" };

function usageClassIcon(usageClass: UsageClass): L.DivIcon { const color = MARKER_COLORS[usageClass]; return L.divIcon({ className: "", html: `<div style="width:16px;height:16px;border-radius:9999px;background:${color};border:2px solid #FFFFFF;box-shadow:0 1px 3px rgba(0,0,0,0.35);"></div>`, iconSize: [16, 16], iconAnchor: [8, 8], popupAnchor: [0, -8] }); }
function FitToMarkers({ positions }: { positions: [number, number][] }) { const map = useMap(); useMemo(() => { if (positions.length === 0) map.setView(DOUALA_CENTER, DEFAULT_ZOOM); else if (positions.length === 1) map.setView(positions[0], 14); else map.fitBounds(L.latLngBounds(positions), { padding: [32, 32] }); }, [positions, map]); return null; }

export function SearchMapClient({ listings }: { listings: ListingSearchResult[] }) {
	const geolocated = useMemo(
		() => listings.filter((listing) => listing.lat !== null && listing.lng !== null),
		[listings],
	);
	const positions: [number, number][] = geolocated.map((listing) => [listing.lat as number, listing.lng as number]);

	return (
		<div className="relative isolate h-full w-full">
			<MapContainer center={DOUALA_CENTER} zoom={DEFAULT_ZOOM} scrollWheelZoom className="h-full w-full rounded-[14px]">
				<TileLayer attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" />
				<FitToMarkers positions={positions} />
				<MarkerClusterGroup chunkedLoading>
					{geolocated.map((listing) => (
						<Marker
							key={listing.id}
							position={[listing.lat as number, listing.lng as number]}
							icon={usageClassIcon(listing.usage_class)}
						>
							<Popup minWidth={220}>
								<ListingCard listing={listing} layout="compact" />
							</Popup>
						</Marker>
					))}
				</MarkerClusterGroup>
			</MapContainer>
			<div
				aria-label="Légende des classes d'usage"
				className="absolute right-3 top-3 z-[1000] flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg bg-white/95 px-3 py-2 text-xs text-ink shadow-sm ring-1 ring-black/5"
			>
				{([
					["residential", "Ménage"],
					["business", "Business"],
					["event", "Évènement"],
				] as const).map(([usageClass, label]) => (
					<span key={usageClass} className="inline-flex items-center gap-1.5 whitespace-nowrap">
						<span
							aria-hidden="true"
							className="h-2.5 w-2.5 rounded-full ring-1 ring-white"
							style={{ backgroundColor: MARKER_COLORS[usageClass] }}
						/>
						{label}
					</span>
				))}
			</div>
		</div>
	);
}
