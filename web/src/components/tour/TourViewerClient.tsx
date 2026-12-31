"use client";

import { Viewer, type ViewerConfig } from "@photo-sphere-viewer/core";
import "@photo-sphere-viewer/core/index.css";
import { GyroscopePlugin } from "@photo-sphere-viewer/gyroscope-plugin";
import { MarkersPlugin } from "@photo-sphere-viewer/markers-plugin";
import "@photo-sphere-viewer/markers-plugin/index.css";
import { VirtualTourPlugin, type VirtualTourNode } from "@photo-sphere-viewer/virtual-tour-plugin";
import "@photo-sphere-viewer/virtual-tour-plugin/index.css";
import { useEffect, useRef } from "react";
import type { Panorama } from "@/lib/panoramas";

/** Textes du lecteur en français. */
const LANG: Record<string, string> = {
  zoom: "Zoom",
  zoomOut: "Dézoomer",
  zoomIn: "Zoomer",
  moveUp: "Regarder en haut",
  moveDown: "Regarder en bas",
  moveLeft: "Tourner à gauche",
  moveRight: "Tourner à droite",
  description: "Description",
  download: "Télécharger",
  fullscreen: "Plein écran",
  loading: "Chargement…",
  menu: "Menu",
  close: "Fermer",
  twoFingers: "Utilisez deux doigts pour vous déplacer",
  ctrlZoom: "Ctrl + molette pour zoomer",
  loadError: "Cette photo 360° ne peut pas être chargée.",
  webglError: "Votre navigateur ne peut pas afficher la visite 360°.",
  gyroscope: "Bouger le téléphone pour regarder autour",
  markers: "Repères",
  markersList: "Liste des repères",
};

export interface TourViewerHandle {
  /** Direction regardée en ce moment (radians), pour la « vue de départ ». */
  getYaw: () => number;
}

function escapeHtml(text: string): string {
  return text.replace(/[&<>"']/g, (char) => `&#${char.charCodeAt(0)};`);
}

function toNodes(panoramas: Panorama[]): VirtualTourNode[] {
  return panoramas.map((room) => ({
    id: room.id,
    panorama: room.url,
    name: room.room,
    caption: room.room,
    thumbnail: room.preview_url,
    data: { yaw: room.yaw },
    links: room.links.map((link) => ({ nodeId: link.to, position: { yaw: link.yaw, pitch: link.pitch } })),
  }));
}

function baseConfig(container: HTMLElement, first: Panorama, navbar: string[], withPanorama: boolean): ViewerConfig {
  return {
    container,
    // En visite, c'est le module des pièces qui charge la première photo : pas de double chargement.
    ...(withPanorama ? { panorama: first.url } : {}),
    caption: first.room,
    defaultYaw: first.yaw,
    defaultPitch: 0,
    defaultZoomLvl: 30,
    navbar,
    lang: LANG,
    loadingTxt: "Chargement…",
    mousewheelCtrlKey: false,
    touchmoveTwoFingers: false,
    moveInertia: true,
  };
}

/**
 * Visite pour les visiteurs : passages en flèches 3D d'une pièce à l'autre,
 * et, sur téléphone, on regarde autour de soi en bougeant l'appareil.
 */
export function TourVisitViewer({
  panoramas,
  currentId,
  onRoomChange,
}: {
  panoramas: Panorama[];
  currentId: string;
  onRoomChange: (id: string) => void;
}) {
  const container = useRef<HTMLDivElement>(null);
  const tour = useRef<VirtualTourPlugin | null>(null);
  const viewer = useRef<Viewer | null>(null);
  const onChange = useRef(onRoomChange);

  useEffect(() => {
    onChange.current = onRoomChange;
  }, [onRoomChange]);

  useEffect(() => {
    const element = container.current;
    const first = panoramas.find((room) => room.id === currentId) ?? panoramas[0];
    if (!element || !first) return;
    let instance: Viewer | null = null;
    // Création au tour suivant : en développement, React monte et démonte l'effet aussitôt,
    // et un lecteur détruit pendant son chargement bloquerait celui qui le remplace.
    const timer = window.setTimeout(() => {
      instance = new Viewer({
        ...baseConfig(element, first, ["zoom", "move", "gyroscope", "caption", "fullscreen"], false),
        plugins: [
          MarkersPlugin,
          [GyroscopePlugin, { touchmove: true }],
          [
            VirtualTourPlugin,
            {
              renderMode: "3d",
              nodes: toNodes(panoramas),
              startNodeId: first.id,
              preload: true,
              transitionOptions: { showLoader: true, speed: "20rpm", effect: "fade", rotation: true },
            },
          ],
        ],
      });
      const created = instance;
      const plugin = created.getPlugin<VirtualTourPlugin>(VirtualTourPlugin);
      plugin.addEventListener("node-changed", ({ node, data }) => {
        // Arrivée par la liste des pièces (pas par une flèche) : on regarde dans la direction choisie par l'équipe.
        if (!data.fromLink) created.rotate({ yaw: Number(node.data?.yaw ?? 0), pitch: 0 });
        onChange.current(node.id);
      });
      viewer.current = created;
      tour.current = plugin;
    }, 0);
    return () => {
      window.clearTimeout(timer);
      tour.current = null;
      viewer.current = null;
      instance?.destroy();
    };
    // Le lecteur est créé une fois par visite ; le changement de pièce passe par setCurrentNode.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [panoramas]);

  useEffect(() => {
    const plugin = tour.current;
    // Tant que la première pièce charge, le module s'en occupe lui-même.
    const shown = plugin?.getCurrentNode();
    if (plugin && shown && shown.id !== currentId) void plugin.setCurrentNode(currentId).catch(() => undefined);
  }, [currentId]);

  return <div ref={container} className="h-full w-full" />;
}

/**
 * Lecteur de l'éditeur : affiche une pièce et ses passages ; un toucher sur
 * la photo donne la position où placer un nouveau passage.
 */
export function TourEditViewer({
  room,
  rooms,
  onPick,
  onLinkClick,
  handle,
}: {
  room: Panorama;
  rooms: Panorama[];
  onPick: (position: { yaw: number; pitch: number }) => void;
  onLinkClick: (index: number) => void;
  handle: (value: TourViewerHandle | null) => void;
}) {
  const container = useRef<HTMLDivElement>(null);
  const viewer = useRef<Viewer | null>(null);
  const markers = useRef<MarkersPlugin | null>(null);
  const shownUrl = useRef<string | null>(null);
  const latest = useRef({ room, rooms, onPick, onLinkClick });

  /** Affiche la pièce demandée et ses passages (rien tant que le lecteur n'existe pas). */
  const sync = useRef(() => {
    const instance = viewer.current;
    const plugin = markers.current;
    if (!instance || !plugin) return;
    const { room: current, rooms: all } = latest.current;
    const names = new Map(all.map((item) => [item.id, item.room]));
    const draw = () =>
      plugin.setMarkers(
        current.links.map((link, index) => ({
          id: `passage-${index}`,
          position: { yaw: link.yaw, pitch: link.pitch },
          html: `<span class="tour-passage">➜ ${escapeHtml(names.get(link.to) ?? "Pièce")}</span>`,
          anchor: "center center",
          tooltip: "Toucher pour retirer ce passage",
          data: { index },
        })),
      );
    instance.setOption("caption", current.room);
    if (shownUrl.current !== current.url) {
      shownUrl.current = current.url;
      plugin.clearMarkers();
      void instance
        .setPanorama(current.url, { position: { yaw: current.yaw, pitch: 0 }, transition: { speed: 600, rotation: false, effect: "fade" } })
        .then((done) => {
          if (done && latest.current.room.url === current.url) draw();
        })
        .catch(() => undefined);
    } else {
      draw();
    }
  });

  useEffect(() => {
    latest.current = { room, rooms, onPick, onLinkClick };
    sync.current();
  }, [room, rooms, onPick, onLinkClick]);

  useEffect(() => {
    const element = container.current;
    if (!element) return;
    let instance: Viewer | null = null;
    // Création au tour suivant (voir TourVisitViewer).
    const timer = window.setTimeout(() => {
      const first = latest.current.room;
      const created = new Viewer({ ...baseConfig(element, first, ["zoom", "move", "caption", "fullscreen"], true), plugins: [MarkersPlugin] });
      instance = created;
      const plugin = created.getPlugin<MarkersPlugin>(MarkersPlugin);
      shownUrl.current = first.url;
      created.addEventListener("click", ({ data }) => {
        if (data.rightclick || data.marker) return;
        latest.current.onPick({ yaw: data.yaw, pitch: data.pitch });
      });
      plugin.addEventListener("select-marker", ({ marker }) => {
        latest.current.onLinkClick(Number(marker.data?.index ?? -1));
      });
      viewer.current = created;
      markers.current = plugin;
      handle({ getYaw: () => created.getPosition().yaw });
      // Passages de la première pièce, une fois sa photo affichée.
      created.addEventListener("ready", () => sync.current(), { once: true });
    }, 0);
    return () => {
      window.clearTimeout(timer);
      handle(null);
      viewer.current = null;
      markers.current = null;
      shownUrl.current = null;
      instance?.destroy();
    };
    // Créé une seule fois ; les changements de pièce passent par sync().
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return <div ref={container} className="h-full w-full" />;
}
