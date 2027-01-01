"use client";

import { ArrowDown, ArrowUp, Compass, ImagePlus, LoaderCircle, Route, Save, Trash2, X } from "lucide-react";
import Link from "next/link";
import { useCallback, useEffect, useRef, useState, type FormEvent } from "react";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { mapPanoramas, preparePanorama, ROOM_SUGGESTIONS, type Panorama } from "@/lib/panoramas";
import { TourEditViewer } from "./TourViewer";
import type { TourViewerHandle } from "./TourViewerClient";

type Message = { tone: "success" | "error"; text: string } | null;

const MAX_ROOMS = 15;

function errorText(cause: unknown, fallback: string): string {
  return cause instanceof Error ? cause.message : fallback;
}

/**
 * Garde les modifications pas encore enregistrées (noms, ordre, passages)
 * quand le serveur renvoie la liste après un ajout ou un retrait.
 */
export function mergeRooms(local: Panorama[], server: Panorama[]): Panorama[] {
  const serverIds = new Set(server.map((room) => room.id));
  const kept = local
    .filter((room) => serverIds.has(room.id))
    .map((room) => ({ ...room, links: room.links.filter((link) => serverIds.has(link.to)) }));
  const keptIds = new Set(kept.map((room) => room.id));
  return [...kept, ...server.filter((room) => !keptIds.has(room.id))];
}

export function PanoramaManager({
  listingId,
  initial,
  embedded = false,
  onChange,
}: {
  listingId: number;
  initial: Panorama[];
  /** Dans le formulaire de publication : pas de lien « Voir l'annonce ». */
  embedded?: boolean;
  onChange?: (rooms: Panorama[]) => void;
}) {
  const [rooms, setRooms] = useState<Panorama[]>(initial);
  const [dirty, setDirty] = useState(false);
  const [selectedId, setSelectedId] = useState<string | null>(initial[0]?.id ?? null);
  const [pending, setPending] = useState<{ yaw: number; pitch: number } | null>(null);
  const [target, setTarget] = useState("");
  const [roomName, setRoomName] = useState<string>(ROOM_SUGGESTIONS[0]);
  const [file, setFile] = useState<File | null>(null);
  const [busy, setBusy] = useState<string | null>(null);
  const [message, setMessage] = useState<Message>(null);
  const [confirmDelete, setConfirmDelete] = useState<string | null>(null);
  const viewerHandle = useRef<TourViewerHandle | null>(null);
  const fileInput = useRef<HTMLInputElement>(null);

  const base = `/listings/${listingId}/panoramas`;

  // Le formulaire de publication suit le nombre de pièces (résumé de la relecture).
  useEffect(() => {
    onChange?.(rooms);
  }, [rooms, onChange]);
  const selected = rooms.find((room) => room.id === selectedId) ?? null;

  function change(next: Panorama[]) {
    setRooms(next);
    setDirty(true);
    setMessage(null);
  }

  function updateRoom(id: string, changes: Partial<Panorama>) {
    change(rooms.map((room) => (room.id === id ? { ...room, ...changes } : room)));
  }

  async function upload(event: FormEvent) {
    event.preventDefault();
    if (!file) return setMessage({ tone: "error", text: "Choisissez une photo 360°." });
    if (!roomName.trim()) return setMessage({ tone: "error", text: "Indiquez le nom de la pièce." });
    setMessage(null);
    try {
      setBusy("Préparation de la photo…");
      const prepared = await preparePanorama(file);
      setBusy("Envoi de la photo…");
      const form = new FormData();
      form.append("panorama", prepared.blob, prepared.name);
      form.append("room", roomName.trim());
      const result = await apiRequest<{ panoramas?: unknown }>(base, "POST", form);
      const server = mapPanoramas(result?.panoramas);
      const merged = mergeRooms(rooms, server);
      setRooms(merged);
      const added = server.find((room) => !rooms.some((existing) => existing.id === room.id));
      if (added) setSelectedId(added.id);
      setFile(null);
      if (fileInput.current) fileInput.current.value = "";
      setMessage({ tone: "success", text: `« ${roomName.trim()} » est ajoutée à la visite.` });
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "L’envoi a échoué. Réessayez.") });
    } finally {
      setBusy(null);
    }
  }

  async function remove(id: string) {
    setBusy("Retrait de la pièce…");
    setMessage(null);
    try {
      const result = await apiRequest<{ panoramas?: unknown }>(`${base}/${id}`, "DELETE");
      const merged = mergeRooms(rooms, mapPanoramas(result?.panoramas));
      setRooms(merged);
      if (selectedId === id) setSelectedId(merged[0]?.id ?? null);
      setConfirmDelete(null);
      setMessage({ tone: "success", text: "Pièce retirée de la visite." });
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "Le retrait a échoué.") });
    } finally {
      setBusy(null);
    }
  }

  async function save() {
    setBusy("Enregistrement de la visite…");
    setMessage(null);
    try {
      const result = await apiRequest<{ panoramas?: unknown }>(base, "PUT", {
        panoramas: rooms.map(({ id, room, yaw, links }) => ({ id, room: room.trim() || "Pièce", yaw, links })),
      });
      setRooms(mapPanoramas(result?.panoramas));
      setDirty(false);
      setMessage({ tone: "success", text: "Visite enregistrée. Elle est visible sur l’annonce." });
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "L’enregistrement a échoué.") });
    } finally {
      setBusy(null);
    }
  }

  function move(index: number, step: -1 | 1) {
    const next = [...rooms];
    const [item] = next.splice(index, 1);
    next.splice(index + step, 0, item);
    change(next);
  }

  const onPick = useCallback((position: { yaw: number; pitch: number }) => {
    setPending(position);
    setTarget("");
  }, []);

  const onLinkClick = useCallback(
    (index: number) => {
      if (!selected || index < 0) return;
      updateRoom(selected.id, { links: selected.links.filter((_, position) => position !== index) });
    },
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [selected, rooms],
  );

  const setHandle = useCallback((value: TourViewerHandle | null) => {
    viewerHandle.current = value;
  }, []);

  function addLink() {
    if (!selected || !pending || !target) return;
    updateRoom(selected.id, { links: [...selected.links, { to: target, yaw: pending.yaw, pitch: pending.pitch }] });
    setPending(null);
  }

  const names = new Map(rooms.map((room) => [room.id, room.room]));

  return (
    <div className="flex flex-col gap-6">
      <section aria-labelledby="ajouter-piece" className="card flex flex-col gap-4 p-5 sm:p-7">
        <div className="flex flex-col gap-1">
          <h2 id="ajouter-piece" className="font-serif text-xl font-semibold">
            Ajouter une pièce
          </h2>
          <p className="text-ink-soft">
            Une photo 360° par pièce, prise au milieu de la pièce, téléphone à hauteur des yeux. La photo est réduite automatiquement avant
            l’envoi.
          </p>
        </div>
        {rooms.length >= MAX_ROOMS ? (
          <Notice tone="neutral">{MAX_ROOMS} pièces au maximum : retirez-en une pour en ajouter une autre.</Notice>
        ) : (
          <form onSubmit={upload} noValidate className="flex flex-col gap-4">
            <div className="grid gap-4 sm:grid-cols-2">
              <label className="field">
                Nom de la pièce
                <input className="control" list="pieces" maxLength={60} value={roomName} onChange={(event) => setRoomName(event.target.value)} />
                <datalist id="pieces">
                  {ROOM_SUGGESTIONS.map((name) => (
                    <option key={name} value={name} />
                  ))}
                </datalist>
              </label>
              <label className="field">
                Photo 360°
                <input
                  ref={fileInput}
                  className="control file:mr-3 file:rounded-full file:border-0 file:bg-forest-tint file:px-3 file:py-1 file:font-semibold file:text-forest-ink"
                  type="file"
                  accept="image/jpeg,image/webp"
                  onChange={(event) => setFile(event.target.files?.[0] ?? null)}
                />
              </label>
            </div>
            <button type="submit" className="btn btn-primary self-start" disabled={busy !== null}>
              {busy ? <LoaderCircle aria-hidden="true" size={18} className="animate-spin" /> : <ImagePlus aria-hidden="true" size={18} />}
              {busy ?? "Ajouter la pièce"}
            </button>
          </form>
        )}
      </section>

      {message && <Notice tone={message.tone}>{message.text}</Notice>}

      {rooms.length > 0 && (
        <section aria-labelledby="pieces-visite" className="card flex flex-col gap-4 p-5 sm:p-7">
          <div className="flex flex-col gap-1">
            <h2 id="pieces-visite" className="font-serif text-xl font-semibold">
              Pièces de la visite
            </h2>
            <p className="text-ink-soft">La première pièce ouvre la visite. Changez l’ordre avec les flèches.</p>
          </div>
          <ol className="flex flex-col gap-2.5">
            {rooms.map((room, index) => (
              <li
                key={room.id}
                className={`flex flex-wrap items-center gap-3 rounded-[12px] border p-2.5 ${room.id === selectedId ? "border-forest bg-forest-tint/50" : "border-hairline"}`}
              >
                <button type="button" onClick={() => setSelectedId(room.id)} aria-label={`Modifier ${room.room}`} className="shrink-0">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={room.preview_url} alt="" className="aspect-[2/1] w-28 rounded-[8px] object-cover" />
                </button>
                <div className="flex min-w-0 flex-[1_1_180px] flex-col gap-1">
                  <input
                    aria-label="Nom de la pièce"
                    className="control min-h-10 py-1.5"
                    maxLength={60}
                    value={room.room}
                    onChange={(event) => updateRoom(room.id, { room: event.target.value })}
                  />
                  <span className="text-xs text-ink-soft">
                    {index === 0 ? "Départ de la visite · " : ""}
                    {room.links.length} passage{room.links.length > 1 ? "s" : ""}
                  </span>
                </div>
                <div className="flex items-center gap-1.5">
                  <button type="button" className="btn btn-secondary h-10 w-10 px-0" aria-label="Monter" disabled={index === 0} onClick={() => move(index, -1)}>
                    <ArrowUp aria-hidden="true" size={17} />
                  </button>
                  <button
                    type="button"
                    className="btn btn-secondary h-10 w-10 px-0"
                    aria-label="Descendre"
                    disabled={index === rooms.length - 1}
                    onClick={() => move(index, 1)}
                  >
                    <ArrowDown aria-hidden="true" size={17} />
                  </button>
                  {confirmDelete === room.id ? (
                    <>
                      <button type="button" className="btn btn-danger min-h-10" disabled={busy !== null} onClick={() => void remove(room.id)}>
                        Retirer
                      </button>
                      <button type="button" className="btn btn-secondary h-10 w-10 px-0" aria-label="Annuler" onClick={() => setConfirmDelete(null)}>
                        <X aria-hidden="true" size={17} />
                      </button>
                    </>
                  ) : (
                    <button
                      type="button"
                      className="btn btn-secondary h-10 w-10 px-0"
                      aria-label={`Retirer ${room.room}`}
                      onClick={() => setConfirmDelete(room.id)}
                    >
                      <Trash2 aria-hidden="true" size={17} />
                    </button>
                  )}
                </div>
              </li>
            ))}
          </ol>
        </section>
      )}

      {selected && (
        <section aria-labelledby="passages" className="card flex flex-col gap-4 p-5 sm:p-7">
          <div className="flex flex-col gap-1">
            <h2 id="passages" className="font-serif text-xl font-semibold">
              Passages depuis « {selected.room} »
            </h2>
            <p className="text-ink-soft">
              Tournez la vue, puis touchez une porte ou un couloir pour y placer un passage vers une autre pièce. Touchez un passage pour le
              retirer.
            </p>
          </div>

          <div className="relative h-[360px] overflow-hidden rounded-[14px] bg-black sm:h-[460px]">
            <TourEditViewer room={selected} rooms={rooms} onPick={onPick} onLinkClick={onLinkClick} handle={setHandle} />
          </div>

          {pending &&
            (rooms.length < 2 ? (
              <Notice tone="neutral">Ajoutez une deuxième pièce pour pouvoir créer un passage.</Notice>
            ) : (
              <div className="flex flex-wrap items-end gap-3 rounded-[12px] bg-forest-tint p-4">
                <label className="field min-w-[200px] flex-1">
                  Ce passage mène vers…
                  <select className="control" value={target} onChange={(event) => setTarget(event.target.value)}>
                    <option value="">Choisir une pièce</option>
                    {rooms
                      .filter((room) => room.id !== selected.id)
                      .map((room) => (
                        <option key={room.id} value={room.id}>
                          {room.room}
                        </option>
                      ))}
                  </select>
                </label>
                <button type="button" className="btn btn-primary" disabled={!target} onClick={addLink}>
                  <Route aria-hidden="true" size={18} />
                  Placer le passage
                </button>
                <button type="button" className="btn btn-secondary" onClick={() => setPending(null)}>
                  Annuler
                </button>
              </div>
            ))}

          {selected.links.length > 0 && (
            <ul aria-label="Passages de cette pièce" className="flex flex-wrap gap-2">
              {selected.links.map((link, index) => (
                <li key={`${link.to}-${index}`}>
                  <button type="button" className="btn btn-secondary min-h-10" onClick={() => onLinkClick(index)}>
                    Vers {names.get(link.to) ?? "Pièce"}
                    <X aria-hidden="true" size={16} />
                  </button>
                </li>
              ))}
            </ul>
          )}

          <button
            type="button"
            className="btn btn-secondary self-start"
            onClick={() => {
              const yaw = viewerHandle.current?.getYaw();
              if (typeof yaw === "number") {
                updateRoom(selected.id, { yaw });
                setMessage({ tone: "success", text: "Vue d’entrée enregistrée. Pensez à enregistrer la visite." });
              }
            }}
          >
            <Compass aria-hidden="true" size={18} />
            Utiliser cette vue en entrant dans la pièce
          </button>
        </section>
      )}

      {rooms.length > 0 && (
        <div className="sticky bottom-3 z-20 flex flex-wrap items-center gap-3 rounded-[14px] border border-hairline bg-surface/95 p-3 shadow-lg backdrop-blur">
          <button type="button" className="btn btn-primary" disabled={!dirty || busy !== null} onClick={() => void save()}>
            <Save aria-hidden="true" size={18} />
            {dirty ? "Enregistrer la visite" : "Visite enregistrée"}
          </button>
          {!embedded && (
            <Link href={`/annonce/${listingId}`} className="btn btn-secondary">
              Voir l’annonce
            </Link>
          )}
          {dirty && <span className="text-sm text-ink-soft">Des modifications ne sont pas encore enregistrées.</span>}
        </div>
      )}
    </div>
  );
}
