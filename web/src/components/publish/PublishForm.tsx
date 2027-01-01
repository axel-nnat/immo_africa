"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { ApiError, apiRequest } from "@/lib/api/client";
import { mapOwnerListing, type OwnerListing, type OwnerPhoto } from "@/lib/api/ownerListings";
import { formatFcfa, formatPricePeriodSuffix } from "@/lib/format";
import { capitalize, CITIES, PROPERTY_TYPE_LABELS, PROPERTY_TYPES, USAGE_OPTIONS } from "@/lib/listingOptions";
import {
  initialFields,
  MAX_PHOTOS,
  parseAmount,
  photoError,
  PHOTO_TYPES,
  stepError,
  toPayload,
  type PublishFields,
} from "@/lib/publishForm";
import { ChoiceChip, Notice } from "@/components/primitives";
import { StepList } from "@/components/StepList";
import { useSession } from "@/components/layout/SessionProvider";
import { LAUNCH_MODE } from "@/lib/launch";
import { LocationPicker } from "./LocationPicker";
import { LocationSearch } from "./LocationSearch";
import { RoomFields, ServiceFields } from "./DetailFields";
import { OwnerContactPicker } from "./OwnerContactPicker";
import { plural } from "@/lib/details";
import type { Panorama } from "@/lib/panoramas";
import { PanoramaManager } from "@/components/tour/PanoramaManager";

const STEPS = ["Le bien", "L’emplacement", "Le prix", "Les photos", "Visite 360°", "Relecture"];
const TOUR_STEP = 5;
const PERIODS = [
  { value: "month", label: "par mois" },
  { value: "day", label: "par jour" },
  { value: "one_time", label: "prix de vente" },
] as const;

interface NewPhoto {
  key: string;
  file: File;
  url: string;
}

export function PublishForm({ listing }: { listing: OwnerListing | null }) {
  const [step, setStep] = useState(1);
  const [fields, setFields] = useState(() => initialFields(listing));
  const [savedPhotos, setSavedPhotos] = useState<OwnerPhoto[]>(listing?.photos ?? []);
  const [removedIds, setRemovedIds] = useState<string[]>([]);
  // Ordre des photos déjà en ligne modifié : envoyé à l'enregistrement.
  const [savedOrderChanged, setSavedOrderChanged] = useState(false);
  const [newPhotos, setNewPhotos] = useState<NewPhoto[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [progress, setProgress] = useState<string | null>(null);
  const [done, setDone] = useState<"submitted" | "published" | "draft" | null>(null);
  const [savedId, setSavedId] = useState<number | null>(null);
  const [panoramas, setPanoramas] = useState<Panorama[]>(listing?.panoramas ?? []);
  // Numéro de l'annonce enregistrée, pour l'étape 360° (un ref ne peut pas être lu pendant l'affichage).
  const [draftId, setDraftId] = useState<number | null>(listing?.id ?? null);
  const { user } = useSession();
  const teamListing = LAUNCH_MODE && user?.role === "admin";
  // Créée une seule fois : si l'envoi d'une photo échoue, un nouvel essai reprend la même annonce.
  const listingId = useRef(listing?.id ?? null);
  const topRef = useRef<HTMLOListElement>(null);
  const urls = useRef<string[]>([]);

  useEffect(() => {
    const created = urls.current;
    return () => created.forEach((url) => URL.revokeObjectURL(url));
  }, []);

  const status = listing?.status ?? "draft";
  const needsSubmit = status === "draft" || status === "rejected";
  const photoCount = savedPhotos.length + newPhotos.length;
  const price = parseAmount(fields.price);
  const priceLabel = price ? `${formatFcfa(price)} ${formatPricePeriodSuffix(fields.period)}`.trim() : "prix à renseigner";
  const cityCenter = CITIES[fields.city] ?? CITIES.Douala;

  function set(changes: Partial<PublishFields>) {
    setFields((current) => ({ ...current, ...changes }));
    setError(null);
  }

  function goTo(target: number) {
    if (target > step) {
      for (let index = 1; index < target; index += 1) {
        const problem = stepError(index, fields);
        if (problem) {
          setStep(index);
          setError(problem);
          return;
        }
      }
    }
    // La visite 360° se rattache à une annonce enregistrée : on enregistre d'abord le brouillon.
    if (target === TOUR_STEP) {
      void openTourStep();
      return;
    }
    setError(null);
    setStep(target);
    topRef.current?.scrollIntoView?.({ block: "start" });
  }

  function addPhotos(files: File[]) {
    const problems = files.map(photoError).filter((problem) => problem !== null);
    const valid = files.filter((file) => photoError(file) === null);
    const room = MAX_PHOTOS - photoCount;
    if (valid.length > room) problems.push(`${MAX_PHOTOS} photos au maximum : les dernières n’ont pas été ajoutées.`);
    const added = valid.slice(0, room).map((file) => ({ key: crypto.randomUUID?.() ?? `${file.name}-${Math.random()}`, file, url: URL.createObjectURL(file) }));
    urls.current.push(...added.map((photo) => photo.url));
    setNewPhotos((current) => [...current, ...added]);
    setError(problems.length > 0 ? problems.join(" ") : null);
  }

  function locateMe() {
    setError(null);
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => set({ position: { lat: coords.latitude, lng: coords.longitude } }),
      () => setError("Votre position n’a pas pu être lue. Touchez la carte pour placer le bien."),
      { enableHighAccuracy: true, timeout: 15_000 },
    );
  }

  /**
   * Enregistre l'annonce (brouillon ou mise à jour) et ses photos, et renvoie
   * son numéro. Utilisé avant la visite 360° (qui se rattache à une annonce
   * existante) et à l'envoi final.
   */
  async function persist(): Promise<number> {
    const payload = toPayload(fields);
    if (listingId.current === null) {
      listingId.current = mapOwnerListing(await apiRequest("/listings", "POST", payload)).id;
    } else {
      await apiRequest(`/listings/${listingId.current}`, "PUT", payload);
    }
    const base = `/listings/${listingId.current}`;

    for (const id of removedIds) {
      await apiRequest(`${base}/photos/${id}`, "DELETE").catch((cause: unknown) => {
        // Déjà retirée lors d'un essai précédent.
        if (!(cause instanceof ApiError && cause.status === 404)) throw cause;
      });
    }
    setRemovedIds([]);

    // Une photo à la fois : supporte les connexions lentes et reprend où l'envoi s'est arrêté.
    const orderedIds = savedPhotos.map((photo) => photo.id);
    for (const [index, photo] of newPhotos.entries()) {
      setProgress(`Envoi de la photo ${index + 1} sur ${newPhotos.length}…`);
      const form = new FormData();
      form.append("photos[]", photo.file);
      const updated = mapOwnerListing(await apiRequest(`${base}/photos`, "POST", form));
      const uploaded = updated.photos.at(-1);
      if (uploaded) {
        orderedIds.push(uploaded.id);
        setSavedPhotos((current) => [...current, { ...uploaded, url: photo.url }]);
      }
      setNewPhotos((current) => current.filter((item) => item.key !== photo.key));
    }

    if (savedOrderChanged && orderedIds.length > 1) {
      setProgress("Enregistrement de l’ordre des photos…");
      await apiRequest(`${base}/photos/order`, "PUT", { ids: orderedIds });
      setSavedOrderChanged(false);
    }
    const id = listingId.current;
    if (id === null) throw new Error("L’enregistrement a échoué. Réessayez.");
    return id;
  }

  function failed(cause: unknown) {
    if (cause instanceof ApiError && cause.status === 403 && listingId.current === null) {
      setError("Vous avez déjà 2 annonces en cours, le maximum d’un compte propriétaire. Modifiez l’une d’elles depuis « Mes annonces ».");
    } else {
      setError(cause instanceof Error ? cause.message : "L’enregistrement a échoué. Réessayez.");
    }
  }

  /** Passage à l'étape 360° : l'annonce est d'abord enregistrée en brouillon. */
  async function openTourStep() {
    setError(null);
    setProgress("Enregistrement du brouillon…");
    try {
      setDraftId(await persist());
      setError(null);
      setStep(TOUR_STEP);
      topRef.current?.scrollIntoView?.({ block: "start" });
    } catch (cause) {
      failed(cause);
    } finally {
      setProgress(null);
    }
  }

  async function save(submit: boolean) {
    setError(null);
    setProgress("Enregistrement de l’annonce…");
    try {
      const id = await persist();
      const base = `/listings/${id}`;
      let published = false;
      if (submit && needsSubmit) {
        setProgress(teamListing ? "Mise en ligne…" : "Envoi pour vérification…");
        const result = await apiRequest<{ status?: string }>(`${base}/submit`, "POST");
        published = result?.status === "published";
      }
      setSavedId(id);
      setDone(!submit ? "draft" : published || teamListing ? "published" : "submitted");
    } catch (cause) {
      failed(cause);
    } finally {
      setProgress(null);
    }
  }

  if (done) {
    return (
      <section className="card flex flex-col gap-4 p-6" role="status">
        <h2 className="title-section">
          {done === "published" ? "Annonce publiée" : done === "submitted" ? "Annonce envoyée" : "Brouillon enregistré"}
        </h2>
        <p className="text-ink-soft">
          {done === "published"
            ? "Elle apparaît dans les résultats dès que ses photos sont prêtes, en général en moins d’une minute."
            : done === "submitted"
              ? "Elle apparaîtra dans les résultats dès que l’équipe l’aura approuvée. S’il manque quelque chose, vous verrez quoi corriger dans « Mes annonces »."
              : "Vous pouvez la reprendre à tout moment depuis « Mes annonces »."}
        </p>
        <div className="flex flex-wrap gap-3">
          <Link href="/mes-annonces" className="btn btn-primary">
            Voir mes annonces
          </Link>
          {savedId !== null && (
            <Link href={`/mes-annonces/${savedId}/visite-360`} className="btn btn-secondary">
              Ajouter une visite 360°
            </Link>
          )}
        </div>
      </section>
    );
  }

  const busy = progress !== null;

  return (
    <>
      <StepList ref={topRef} steps={STEPS} current={step} />

      <section className="card flex flex-col gap-5 p-6">
        {step === 1 && (
          <>
            <h2 className="title-section">Quel bien proposez-vous ?</h2>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Usage</strong>
              <div role="group" aria-label="Usage" className="flex flex-wrap gap-2">
                {USAGE_OPTIONS.map(({ value, label }) => (
                  <ChoiceChip
                    key={value}
                    active={fields.usage === value}
                    onClick={() => set({ usage: value, type: PROPERTY_TYPES[value][0], period: value === "event" ? "day" : "month" })}
                  >
                    {label}
                  </ChoiceChip>
                ))}
              </div>
            </div>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Type de bien</strong>
              <div role="group" aria-label="Type de bien" className="flex flex-wrap gap-2">
                {PROPERTY_TYPES[fields.usage].map((type) => (
                  <ChoiceChip key={type} active={fields.type === type} onClick={() => set({ type })}>
                    {PROPERTY_TYPE_LABELS[type]}
                  </ChoiceChip>
                ))}
              </div>
            </div>
            <RoomFields
              details={fields.details}
              withRooms={fields.type !== "shop" && fields.type !== "warehouse" && fields.type !== "land" && fields.type !== "event_hall"}
              onChange={(details) => set({ details })}
            />
            <label className="field">
              Titre de l’annonce
              <input
                className="control"
                maxLength={255}
                placeholder="Ex. : Appartement 3 pièces lumineux"
                value={fields.title}
                onChange={(event) => set({ title: event.target.value })}
              />
            </label>
            <label className="field sm:max-w-[240px]">
              Surface (m²)
              <input
                className="control"
                inputMode="decimal"
                value={fields.surface}
                onChange={(event) => set({ surface: event.target.value })}
              />
            </label>
            <label className="field">
              Description
              <textarea
                className="control"
                rows={5}
                placeholder="L’étage, les pièces, la rue, ce qui est inclus…"
                value={fields.description}
                onChange={(event) => set({ description: event.target.value })}
              />
            </label>
            <ServiceFields details={fields.details} amenities={fields.amenities} onChange={(changes) => set(changes)} />
            {teamListing && <OwnerContactPicker value={fields.ownerContactId} onChange={(ownerContactId) => set({ ownerContactId })} />}
          </>
        )}

        {step === 2 && (
          <>
            <h2 className="title-section">Où se trouve-t-il ?</h2>
            <div className="grid gap-5 sm:grid-cols-2">
              <label className="field">
                Ville
                <select className="control" value={fields.city} onChange={(event) => set({ city: event.target.value, position: null })}>
                  {[...new Set([...Object.keys(CITIES), fields.city])].map((city) => (
                    <option key={city}>{city}</option>
                  ))}
                </select>
              </label>
              <label className="field">
                Quartier
                <input
                  className="control"
                  maxLength={255}
                  value={fields.neighborhood}
                  onChange={(event) => set({ neighborhood: event.target.value })}
                />
              </label>
            </div>
            <label className="field">
              Repère connu
              <input
                className="control"
                maxLength={255}
                placeholder="Ex. : À deux rues du Carrefour Kotto"
                value={fields.landmark}
                onChange={(event) => set({ landmark: event.target.value })}
              />
              <span className="hint">C’est la première information que voient les visiteurs.</span>
            </label>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Position sur la carte</strong>
              <LocationSearch
                city={fields.city}
                suggestion={[fields.landmark, fields.neighborhood].filter((part) => part.trim()).join(", ")}
                onPick={({ lat, lng }) => set({ position: { lat, lng } })}
              />
              <LocationPicker value={fields.position} center={cityCenter} onChange={(position) => set({ position })} />
              <span className="hint">
                {fields.position ? "Position enregistrée. " : ""}Cherchez le lieu ci-dessus, ou touchez la carte pour placer le point. Les
                visiteurs voient une position approximative.
              </span>
              <button type="button" className="btn btn-secondary self-start" onClick={locateMe}>
                Je suis sur place, utiliser ma position
              </button>
            </div>
          </>
        )}

        {step === 3 && (
          <>
            <h2 className="title-section">À quel prix ?</h2>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Le prix est</strong>
              <div role="group" aria-label="Le prix est" className="flex flex-wrap gap-2">
                {PERIODS.map(({ value, label }) => (
                  <ChoiceChip key={value} active={fields.period === value} onClick={() => set({ period: value })}>
                    {label}
                  </ChoiceChip>
                ))}
              </div>
            </div>
            <div className="grid gap-5 sm:grid-cols-3">
              {(
                [
                  ["price", "Prix (FCFA)"],
                  ["charges", "Charges (FCFA)"],
                  ["deposit", "Caution (FCFA)"],
                ] as const
              ).map(([key, label]) => (
                <label key={key} className="field">
                  {label}
                  <input
                    className="control"
                    inputMode="numeric"
                    value={fields[key]}
                    onChange={(event) => set({ [key]: event.target.value })}
                  />
                </label>
              ))}
            </div>
            <div className="grid gap-5 sm:grid-cols-2">
              {fields.period === "month" && (
                <label className="field">
                  Avance demandée
                  <select
                    className="control"
                    value={fields.details.advance_months ?? ""}
                    onChange={(event) =>
                      set({ details: { ...fields.details, advance_months: event.target.value === "" ? undefined : Number(event.target.value) } })
                    }
                  >
                    <option value="">Non précisée</option>
                    {[1, 2, 3, 4, 5, 6, 8, 10, 12].map((months) => (
                      <option key={months} value={months}>
                        {months} mois de loyer
                      </option>
                    ))}
                  </select>
                  <span className="hint">Affichée clairement : c’est la première question des locataires.</span>
                </label>
              )}
              <label className="field">
                Disponible à partir du
                <input className="control" type="date" value={fields.availableFrom} onChange={(event) => set({ availableFrom: event.target.value })} />
                <span className="hint">Laissez vide si le bien est libre maintenant.</span>
              </label>
            </div>
            <Notice tone="neutral">Les visiteurs verront : {priceLabel}</Notice>
          </>
        )}

        {step === 4 && (
          <>
            <h2 className="title-section">Ajoutez vos photos</h2>
            <p className="text-ink-soft">
              Trois photos au minimum aident les visiteurs et accélèrent la vérification. La première sert de couverture : changez l’ordre
              avec les flèches.
            </p>
            {photoCount > 0 && (
              <ul className="grid grid-cols-2 gap-3.5 sm:grid-cols-3">
                {savedPhotos.map((photo, index) => (
                  <PhotoTile
                    key={photo.id}
                    url={photo.url}
                    label={photo.failed ? "Photo illisible, à remplacer" : photo.url ? null : "En préparation"}
                    index={index}
                    onMove={(step) => {
                      setSavedPhotos((current) => move(current, index, step));
                      setSavedOrderChanged(true);
                    }}
                    canMove={[index > 0, index < savedPhotos.length - 1]}
                    onRemove={() => {
                      setRemovedIds((current) => [...current, photo.id]);
                      setSavedPhotos((current) => current.filter((item) => item.id !== photo.id));
                    }}
                  />
                ))}
                {newPhotos.map((photo, index) => (
                  <PhotoTile
                    key={photo.key}
                    url={photo.url}
                    label={null}
                    index={savedPhotos.length + index}
                    onMove={(step) => setNewPhotos((current) => move(current, index, step))}
                    canMove={[index > 0, index < newPhotos.length - 1]}
                    onRemove={() => setNewPhotos((current) => current.filter((item) => item.key !== photo.key))}
                  />
                ))}
              </ul>
            )}
            <label className="btn btn-secondary cursor-pointer self-start focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-ocre">
              Ajouter des photos
              <input
                type="file"
                multiple
                accept={PHOTO_TYPES.join(",")}
                className="sr-only"
                onChange={(event) => {
                  addPhotos([...(event.target.files ?? [])]);
                  event.target.value = "";
                }}
              />
            </label>
            <p className="hint">JPG, PNG ou WebP, 8 Mo par photo, 20 photos au maximum.</p>
          </>
        )}

        {step === TOUR_STEP && draftId !== null && (
          <>
            <div className="flex flex-col gap-2">
              <h2 className="title-section">Visite 360° (facultatif)</h2>
              <p className="text-ink-soft">
                Une photo 360° par pièce : les visiteurs entrent dans le bien depuis leur téléphone, comme s’ils y étaient. C’est ce
                qui fait la différence avec les autres sites. Vous pouvez aussi passer cette étape et l’ajouter plus tard depuis
                « Annonces ».
              </p>
            </div>
            <PanoramaManager listingId={draftId} initial={panoramas} embedded onChange={setPanoramas} />
          </>
        )}

        {step === 6 && (
          <>
            <h2 className="title-section">Relisez avant d’envoyer</h2>
            <dl className="grid gap-4 sm:grid-cols-2">
              {[
                ["Titre", fields.title],
                ["Type de bien", PROPERTY_TYPE_LABELS[fields.type]],
                ["Emplacement", [fields.landmark, fields.neighborhood, fields.city].filter((part) => part.trim()).join(", ")],
                ["Prix", priceLabel],
                [
                  "Pièces",
                  [
                    fields.details.bedrooms !== undefined && plural(fields.details.bedrooms, "chambre"),
                    fields.details.bathrooms !== undefined && plural(fields.details.bathrooms, "douche"),
                    fields.details.furnished !== undefined && (fields.details.furnished ? "meublé" : "non meublé"),
                  ]
                    .filter(Boolean)
                    .join(", ") || "Non précisé",
                ],
                ["Équipements", fields.amenities.map(capitalize).join(", ") || "Aucun"],
                ["Photos", String(photoCount)],
                ["Visite 360°", panoramas.length > 0 ? plural(panoramas.length, "pièce") : "Aucune (facultatif)"],
              ].map(([term, value]) => (
                <div key={term}>
                  <dt className="text-[15px] text-ink-soft">{term}</dt>
                  <dd className="font-semibold">{value}</dd>
                </div>
              ))}
            </dl>
            {photoCount < 3 && (
              <Notice tone="warning">Il y a moins de 3 photos : l’annonce risque d’être renvoyée pour correction.</Notice>
            )}
            <p className="text-ink-soft">Notre équipe relit chaque annonce avant sa publication.</p>
          </>
        )}

        {error && <Notice tone="error">{error}</Notice>}
        {progress && <Notice tone="neutral">{progress}</Notice>}

        <div className="flex flex-wrap items-center justify-between gap-3">
          {step > 1 ? (
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => goTo(step - 1)}>
              Retour
            </button>
          ) : (
            <span />
          )}
          {step < STEPS.length ? (
            <button type="button" className="btn btn-primary" onClick={() => goTo(step + 1)}>
              Continuer
            </button>
          ) : (
            <div className="flex flex-wrap gap-3">
              {needsSubmit && (
                <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void save(false)}>
                  Garder en brouillon
                </button>
              )}
              <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void save(true)}>
                {needsSubmit ? (teamListing ? "Publier l’annonce" : "Envoyer pour vérification") : "Enregistrer les changements"}
              </button>
            </div>
          )}
        </div>
      </section>
    </>
  );
}

/** Déplace un élément d'une case vers la gauche (-1) ou la droite (+1). */
function move<T>(items: T[], index: number, step: -1 | 1): T[] {
  const target = index + step;
  if (target < 0 || target >= items.length) return items;
  const next = [...items];
  [next[index], next[target]] = [next[target], next[index]];
  return next;
}

function PhotoTile({
  url,
  label,
  index,
  onRemove,
  onMove,
  canMove,
}: {
  url: string | null;
  label: string | null;
  index: number;
  onRemove: () => void;
  onMove: (step: -1 | 1) => void;
  canMove: [boolean, boolean];
}) {
  return (
    <li className="flex flex-col gap-1.5">
      <div className="relative aspect-[4/3] overflow-hidden rounded-[10px] bg-hairline">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        {url && <img src={url} alt={`Photo ${index + 1}`} className="h-full w-full object-cover" />}
        {(label ?? (index === 0 ? "Couverture" : null)) && (
          <span className="absolute bottom-2 left-2 rounded-md bg-white/90 px-2 py-0.5 text-xs font-semibold">
            {label ?? "Couverture"}
          </span>
        )}
      </div>
      <div className="flex items-center justify-between gap-1">
        <button
          type="button"
          aria-label={`Avancer la photo ${index + 1}`}
          disabled={!canMove[0]}
          onClick={() => onMove(-1)}
          className="grid h-11 w-11 place-items-center rounded-full text-ink hover:bg-sand disabled:opacity-30"
        >
          <ChevronLeft aria-hidden="true" size={20} />
        </button>
        <button type="button" aria-label={`Retirer la photo ${index + 1}`} onClick={onRemove} className="min-h-11 text-[15px] font-semibold text-terracotta">
          Retirer
        </button>
        <button
          type="button"
          aria-label={`Reculer la photo ${index + 1}`}
          disabled={!canMove[1]}
          onClick={() => onMove(1)}
          className="grid h-11 w-11 place-items-center rounded-full text-ink hover:bg-sand disabled:opacity-30"
        >
          <ChevronRight aria-hidden="true" size={20} />
        </button>
      </div>
    </li>
  );
}
