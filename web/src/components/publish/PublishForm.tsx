"use client";

import Link from "next/link";
import { useEffect, useRef, useState } from "react";
import { ApiError, apiRequest } from "@/lib/api/client";
import { mapOwnerListing, type OwnerListing, type OwnerPhoto } from "@/lib/api/ownerListings";
import { formatFcfa, formatPricePeriodSuffix } from "@/lib/format";
import { AMENITIES, capitalize, CITIES, PROPERTY_TYPE_LABELS, PROPERTY_TYPES, USAGE_OPTIONS } from "@/lib/listingOptions";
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

const STEPS = ["Le bien", "L’emplacement", "Le prix", "Les photos", "Relecture"];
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
  const [newPhotos, setNewPhotos] = useState<NewPhoto[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [progress, setProgress] = useState<string | null>(null);
  const [done, setDone] = useState<"submitted" | "published" | "draft" | null>(null);
  const [savedId, setSavedId] = useState<number | null>(null);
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

  async function save(submit: boolean) {
    setError(null);
    setProgress("Enregistrement de l’annonce…");
    try {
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
      for (const [index, photo] of newPhotos.entries()) {
        setProgress(`Envoi de la photo ${index + 1} sur ${newPhotos.length}…`);
        const form = new FormData();
        form.append("photos[]", photo.file);
        const updated = mapOwnerListing(await apiRequest(`${base}/photos`, "POST", form));
        const uploaded = updated.photos.at(-1);
        if (uploaded) setSavedPhotos((current) => [...current, { ...uploaded, url: photo.url }]);
        setNewPhotos((current) => current.filter((item) => item.key !== photo.key));
      }

      let published = false;
      if (submit && needsSubmit) {
        setProgress(teamListing ? "Mise en ligne…" : "Envoi pour vérification…");
        const result = await apiRequest<{ status?: string }>(`${base}/submit`, "POST");
        published = result?.status === "published";
      }
      setSavedId(listingId.current);
      setDone(!submit ? "draft" : published || teamListing ? "published" : "submitted");
    } catch (cause) {
      if (cause instanceof ApiError && cause.status === 403 && listingId.current === null) {
        setError("Vous avez déjà 2 annonces en cours, le maximum d’un compte propriétaire. Modifiez l’une d’elles depuis « Mes annonces ».");
      } else {
        setError(cause instanceof Error ? cause.message : "L’enregistrement a échoué. Réessayez.");
      }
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
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Équipements</strong>
              <div role="group" aria-label="Équipements" className="flex flex-wrap gap-2">
                {[...new Set([...AMENITIES, ...fields.amenities])].map((amenity) => {
                  const active = fields.amenities.includes(amenity);
                  return (
                    <ChoiceChip
                      key={amenity}
                      active={active}
                      onClick={() =>
                        set({ amenities: active ? fields.amenities.filter((item) => item !== amenity) : [...fields.amenities, amenity] })
                      }
                    >
                      {capitalize(amenity)}
                    </ChoiceChip>
                  );
                })}
              </div>
            </div>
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
            <Notice tone="neutral">Les visiteurs verront : {priceLabel}</Notice>
          </>
        )}

        {step === 4 && (
          <>
            <h2 className="title-section">Ajoutez vos photos</h2>
            <p className="text-ink-soft">
              Trois photos au minimum aident les visiteurs et accélèrent la vérification. La première sert de couverture.
            </p>
            {photoCount > 0 && (
              <ul className="grid grid-cols-2 gap-3.5 sm:grid-cols-3">
                {savedPhotos.map((photo, index) => (
                  <PhotoTile
                    key={photo.id}
                    url={photo.url}
                    label={photo.failed ? "Photo illisible, à remplacer" : photo.url ? null : "En préparation"}
                    index={index}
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

        {step === 5 && (
          <>
            <h2 className="title-section">Relisez avant d’envoyer</h2>
            <dl className="grid gap-4 sm:grid-cols-2">
              {[
                ["Titre", fields.title],
                ["Type de bien", PROPERTY_TYPE_LABELS[fields.type]],
                ["Emplacement", [fields.landmark, fields.neighborhood, fields.city].filter((part) => part.trim()).join(", ")],
                ["Prix", priceLabel],
                ["Équipements", fields.amenities.map(capitalize).join(", ") || "Aucun"],
                ["Photos", String(photoCount)],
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

function PhotoTile({
  url,
  label,
  index,
  onRemove,
}: {
  url: string | null;
  label: string | null;
  index: number;
  onRemove: () => void;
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
      <button type="button" aria-label={`Retirer la photo ${index + 1}`} onClick={onRemove} className="min-h-11 text-[15px] font-semibold text-terracotta">
        Retirer
      </button>
    </li>
  );
}
