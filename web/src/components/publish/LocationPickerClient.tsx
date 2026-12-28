"use client";

import L from "leaflet";
import "leaflet/dist/leaflet.css";
import { useEffect } from "react";
import { MapContainer, Marker, TileLayer, useMap, useMapEvents } from "react-leaflet";

export interface Position {
  lat: number;
  lng: number;
}

const PIN = L.divIcon({
  className: "",
  html: '<div style="width:26px;height:26px;box-sizing:border-box;border-radius:99px;background:#b5502e;border:5px solid #fff;box-shadow:0 0 0 2px #b5502e"></div>',
  iconSize: [26, 26],
  iconAnchor: [13, 13],
});

function ClickToPlace({ onChange }: { onChange: (position: Position) => void }) {
  useMapEvents({ click: ({ latlng }) => onChange({ lat: latlng.lat, lng: latlng.lng }) });
  return null;
}

function Recenter({ lat, lng, zoom }: Position & { zoom: number }) {
  const map = useMap();
  useEffect(() => {
    map.setView([lat, lng], Math.max(zoom, map.getZoom()));
  }, [map, lat, lng, zoom]);
  return null;
}

export function LocationPickerClient({
  value,
  center,
  onChange,
}: {
  value: Position | null;
  center: [number, number];
  onChange: (position: Position) => void;
}) {
  const [lat, lng] = value ? [value.lat, value.lng] : center;
  return (
    <MapContainer center={[lat, lng]} zoom={value ? 15 : 12} className="isolate h-[320px] w-full rounded-xl border border-control">
      <TileLayer
        attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
      />
      <ClickToPlace onChange={onChange} />
      <Recenter lat={lat} lng={lng} zoom={value ? 15 : 12} />
      {value && (
        <Marker
          position={[value.lat, value.lng]}
          icon={PIN}
          draggable
          alt="Position du bien"
          eventHandlers={{
            dragend: (event) => {
              const position = (event.target as L.Marker).getLatLng();
              onChange({ lat: position.lat, lng: position.lng });
            },
          }}
        />
      )}
    </MapContainer>
  );
}
