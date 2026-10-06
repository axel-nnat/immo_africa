import type { ListingDetail, PublicInspection } from "@/lib/api/listings";
import { formatFcfa, formatPricePeriodSuffix, formatSurface } from "@/lib/format";
import { UsageBadge } from "@/components/primitives";

const INSPECTION_CATEGORIES = [
  { code: "emplacement_quartier", label: "Emplacement et quartier", weight: 20 },
  { code: "securite_surveillance", label: "Sécurité et surveillance", weight: 18 },
  { code: "etat_batiment", label: "État du bâtiment", weight: 20 },
  { code: "equipements_services", label: "Équipements et services", weight: 22 },
  { code: "environnement_cadre_vie", label: "Environnement et cadre de vie", weight: 10 },
  { code: "accessibilite_transport", label: "Accessibilité et transport", weight: 10 },
] as const;

const PROPERTY_TYPE_LABELS: Record<string, string> = {
  studio: "Studio",
  apartment: "Appartement",
  villa: "Villa",
  room: "Chambre",
  shared: "Colocation",
  office: "Bureau",
  shop: "Commerce",
  warehouse: "Entrepôt",
  land: "Terrain à vocation économique",
  event_hall: "Salle",
};

function OutlineCheck() {
  return (
    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.6" className="h-5 w-5 shrink-0 text-forest">
      <path strokeLinecap="round" strokeLinejoin="round" d="m5 12 4 4L19 6" />
    </svg>
  );
}

function InspectionSection({
  detail,
  inspection,
}: {
  detail: ListingDetail;
  inspection: PublicInspection | null;
}) {
  if (inspection === null) {
    return (
      <section aria-labelledby="inspection-title" className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
        <h2 id="inspection-title" className="font-serif text-xl font-medium text-ink">Confiance et inspection</h2>
        <p className="mt-3 text-sm text-ink-soft">Inspection à venir</p>
      </section>
    );
  }

  const index = inspection.final_index ?? detail.indice_immoafrica;

  return (
    <section aria-labelledby="inspection-title" className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 id="inspection-title" className="font-serif text-xl font-medium text-ink">Indice ImmoAfrica</h2>
          <p className="mt-1 text-sm text-ink-soft">Résultat de l’inspection du logement</p>
        </div>
        <p className="font-mono text-2xl font-semibold text-indigo">
          {index === null ? "—" : Math.round(index)}
          <span className="ml-1 text-sm font-normal text-ink-soft">/100</span>
        </p>
      </div>
      <ul className="mt-5 grid gap-3 sm:grid-cols-2">
        {INSPECTION_CATEGORIES.map(({ code, label, weight }) => {
          const score = inspection.category_scores[code];
          return (
            <li key={code} className="flex items-center justify-between gap-3 rounded-[10px] bg-page px-3 py-2.5 text-sm">
              <span className="text-ink">{label}</span>
              <span className="shrink-0 font-mono text-xs text-ink-soft">
                {score === undefined ? "Non évalué" : `${Math.round(score)} %`} · {weight} %
              </span>
            </li>
          );
        })}
      </ul>
      {inspection.inspection_notes.length > 0 && (
        <div className="mt-5 border-t border-hairline pt-4">
          <h3 className="text-sm font-semibold text-ink">Points de vigilance</h3>
          <ul className="mt-2 list-inside list-disc space-y-1 text-sm text-ink-soft">
            {inspection.inspection_notes.map((flag, index) => (
              <li key={`${flag.category ?? "point"}-${index}`}>{flag.description}</li>
            ))}
          </ul>
        </div>
      )}
      {inspection.inspected_at && (
        <p className="mt-4 text-xs text-ink-muted">
          Inspection du {new Intl.DateTimeFormat("fr-FR", { dateStyle: "long" }).format(new Date(inspection.inspected_at))}
        </p>
      )}
    </section>
  );
}

export function ListingDetailView({
  detail,
  inspection,
}: {
  detail: ListingDetail;
  inspection: PublicInspection | null;
}) {
  const location = [detail.neighborhood, detail.city].filter(Boolean).join(", ");

  return (
    <main className="mx-auto flex w-full max-w-5xl flex-col gap-5 px-4 py-6 sm:py-8">
      <a href="/recherche" className="w-fit text-sm font-medium text-forest hover:underline">
        Retour aux résultats
      </a>

      <section aria-label="Photos de l’annonce" className="grid gap-2 sm:grid-cols-2">
        {detail.photo_urls.length > 0 ? (
          detail.photo_urls.map((url, index) => (
            <div key={`${url}-${index}`} className="aspect-[4/3] overflow-hidden rounded-[14px] bg-hairline">
              {/* Medium R2 variants are already processed; preserve direct loading for offline caching. */}
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={url}
                alt={`${detail.title ?? "Annonce"} — photo ${index + 1}`}
                width={1280}
                height={960}
                loading="lazy"
                className="h-full w-full object-cover"
              />
            </div>
          ))
        ) : (
          <div className="flex aspect-[4/3] items-center justify-center rounded-[14px] bg-hairline text-sm text-ink-muted">
            Aucune photo disponible
          </div>
        )}
      </section>

      <section className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div className="min-w-0">
            <h1 className="font-serif text-2xl font-semibold text-ink sm:text-3xl">
              {detail.title ?? "Annonce sans titre"}
            </h1>
            <div className="mt-3 flex flex-wrap items-center gap-2">
              {detail.usage_class && <UsageBadge usageClass={detail.usage_class} />}
              {detail.property_type && (
                <span className="text-sm text-ink-soft">
                  {PROPERTY_TYPE_LABELS[detail.property_type] ?? detail.property_type}
                </span>
              )}
            </div>
          </div>
        </div>

        <div className="mt-5 grid gap-3 sm:grid-cols-3">
          <div>
            <p className="text-xs text-ink-muted">Prix</p>
            <p className="mt-1 font-mono text-xl font-bold text-ink">
              {formatFcfa(detail.price)}
              <span className="ml-1 font-sans text-sm font-normal text-ink-soft">
                {formatPricePeriodSuffix(detail.price_period)}
              </span>
            </p>
          </div>
          {detail.charges !== null && (
            <div>
              <p className="text-xs text-ink-muted">Charges</p>
              <p className="mt-1 font-mono text-sm font-semibold text-ink">{formatFcfa(detail.charges)}</p>
            </div>
          )}
          {detail.deposit_amount !== null && (
            <div>
              <p className="text-xs text-ink-muted">Dépôt de garantie</p>
              <p className="mt-1 font-mono text-sm font-semibold text-ink">{formatFcfa(detail.deposit_amount)}</p>
            </div>
          )}
        </div>
      </section>

      <section aria-labelledby="location-title" className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
        <h2 id="location-title" className="font-serif text-xl font-medium text-ink">Localisation indicative</h2>
        {detail.landmark ? (
          <p className="mt-3 font-medium text-ink">{detail.landmark}</p>
        ) : (
          <p className="mt-3 font-medium text-ink">{detail.display_location ?? "Localisation non communiquée"}</p>
        )}
        {detail.landmark && location && <p className="mt-1 text-sm text-ink-soft">{location}</p>}
        {detail.lat !== null && detail.lng !== null && (
          <p className="mt-2 text-xs text-ink-muted">Position indicative sur la carte</p>
        )}
      </section>

      <section aria-labelledby="description-title" className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
        <h2 id="description-title" className="font-serif text-xl font-medium text-ink">Description</h2>
        <p className="mt-3 whitespace-pre-line text-sm leading-6 text-ink-soft">
          {detail.description ?? "Aucune description disponible."}
        </p>
        {formatSurface(detail.surface_m2) && (
          <p className="mt-4 text-sm text-ink"><span className="font-medium">Surface :</span> {formatSurface(detail.surface_m2)}</p>
        )}
      </section>

      <section aria-labelledby="amenities-title" className="rounded-[14px] border border-hairline bg-surface p-5 sm:p-6">
        <h2 id="amenities-title" className="font-serif text-xl font-medium text-ink">Équipements</h2>
        {detail.amenities.length > 0 ? (
          <ul className="mt-3 grid gap-3 sm:grid-cols-2">
            {detail.amenities.map((amenity) => (
              <li key={amenity} className="flex items-center gap-2 text-sm text-ink-soft">
                <OutlineCheck />
                {amenity}
              </li>
            ))}
          </ul>
        ) : (
          <p className="mt-3 text-sm text-ink-soft">Aucun équipement renseigné.</p>
        )}
      </section>

      <InspectionSection detail={detail} inspection={inspection} />
    </main>
  );
}
