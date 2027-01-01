import { Eye, Rotate3d } from "lucide-react";
import Link from "next/link";
import type { ListingDetail, PublicInspection } from "@/lib/api/listings";
import { FEES } from "@/lib/fees";
import { formatFcfa, formatPricePeriodSuffix } from "@/lib/format";
import { PROPERTY_TYPE_LABELS } from "@/lib/listingOptions";
import { IndiceChip, UsageBadge } from "@/components/primitives";
import { PinIcon } from "@/components/search/PinIcon";
import { StayPicker } from "@/components/bookings/StayPicker";
import { isBookable, todayInDouala, type BlockedRange } from "@/lib/booking";
import { ApplyLink } from "./ApplyLink";
import { ContactOwner } from "./ContactOwner";
import { LaunchContact } from "./LaunchContact";
import { MobileContactBar } from "./MobileContactBar";
import { LAUNCH_MODE } from "@/lib/launch";
import { PhotoGallery } from "./PhotoGallery";
import { VirtualTour } from "@/components/tour/VirtualTour";
import { ScoreBars } from "./ScoreBars";
import { FavoriteButton } from "./FavoriteButton";
import { FactGrid, keyFacts, serviceFacts } from "./ListingFacts";
import { NearbyPlaces } from "./NearbyPlaces";
import { ShareListing } from "./ShareListing";
import { isRecent } from "@/lib/details";
import { ListingCard } from "@/components/search/ListingCard";
import type { ListingSearchResult } from "@/lib/types";
import { Badge } from "@/components/primitives";

function InspectionSection({ detail, inspection }: { detail: ListingDetail; inspection: PublicInspection | null }) {
  const index = inspection?.final_index ?? detail.indice_immoafrica;

  return (
    <section aria-labelledby="inspection-title" className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-baseline justify-between gap-3">
        <h2 id="inspection-title" className="title-section">
          Indice ImmoAfrica
        </h2>
        {inspection && index !== null && (
          <p className="font-mono text-[34px] font-semibold leading-none text-indigo">
            <span>{Math.round(index)}</span>
            <span className="text-base">/100</span>
          </p>
        )}
      </div>
      {inspection === null ? (
        <p className="text-ink-soft">Aucun inspecteur n’a encore visité ce bien.</p>
      ) : (
        <>
          <ScoreBars scores={inspection.category_scores} />
          {inspection.inspection_notes.length > 0 && (
            <div>
              <h3 className="font-semibold">Points de vigilance</h3>
              <ul className="mt-2 list-disc space-y-1 pl-5 text-ink-soft">
                {inspection.inspection_notes.map((flag, position) => (
                  <li key={`${flag.category ?? "point"}-${position}`}>{flag.description}</li>
                ))}
              </ul>
            </div>
          )}
          {inspection.inspected_at && (
            <p className="text-sm text-ink-soft">
              Inspection du {new Intl.DateTimeFormat("fr-FR", { dateStyle: "long" }).format(new Date(inspection.inspected_at))}
            </p>
          )}
        </>
      )}
    </section>
  );
}

function CostSummary({ detail }: { detail: ListingDetail }) {
  if (detail.price_period !== "month" || detail.price === null) return null;
  const advance = detail.details?.advance_months ?? 0;
  const lines = [
    // Au Cameroun, on paie souvent plusieurs mois de loyer d'avance à l'entrée.
    advance > 1 ? ([`Loyer d’avance (${advance} mois)`, detail.price * advance] as const) : (["Premier loyer", detail.price] as const),
    ["Charges du mois", detail.charges ?? 0],
    ["Caution", detail.deposit_amount ?? 0],
    // Les frais ImmoAfrica ne sont pas encore encaissés pendant la phase de lancement.
    ...(LAUNCH_MODE
      ? []
      : ([
          ["Frais de dossier, votre part", FEES.application.seeker],
          ["Rédaction du bail, votre part", FEES.lease.seeker],
        ] as const)),
  ] as const;
  const visible = lines.filter(([, amount]) => amount > 0);

  return (
    <section aria-labelledby="cost-title" className="card flex flex-col gap-3 p-6">
      <h2 id="cost-title" className="font-serif text-xl font-semibold">
        À prévoir pour emménager
      </h2>
      <dl className="flex flex-col gap-2.5 text-[15px]">
        {visible.map(([label, amount]) => (
          <div key={label} className="flex justify-between gap-3">
            <dt className="text-ink-soft">{label}</dt>
            <dd className="font-mono font-semibold">{formatFcfa(amount)}</dd>
          </div>
        ))}
        <div className="flex justify-between gap-3 border-t border-hairline pt-3 text-base">
          <dt className="font-semibold">Total</dt>
          <dd className="font-mono font-semibold">{formatFcfa(visible.reduce((sum, [, amount]) => sum + amount, 0))}</dd>
        </div>
      </dl>
      <p className="hint">
        {LAUNCH_MODE
          ? "Montants indiqués par le propriétaire, à confirmer avec nous avant la visite."
          : "La caution reste bloquée pendant le bail. Elle vous revient après l’état des lieux de sortie."}
      </p>
    </section>
  );
}

export function ListingDetailView({
  detail,
  inspection,
  blockedRanges = null,
  similar = [],
}: {
  detail: ListingDetail;
  inspection: PublicInspection | null;
  blockedRanges?: BlockedRange[] | null;
  similar?: ListingSearchResult[];
}) {
  const bookable = isBookable(detail);
  const title = detail.title ?? "Annonce sans titre";
  const place = [detail.neighborhood, detail.city].filter(Boolean).join(", ");
  const whatsappMessage = `Bonjour, je suis intéressé(e) par l’annonce « ${title} »${place ? ` (${place})` : ""} sur ImmoAfrica (n° ${detail.id}). Est-elle toujours disponible ?`;
  const propertyType = detail.property_type && (PROPERTY_TYPE_LABELS[detail.property_type] ?? detail.property_type);
  const details = detail.details ?? {};
  const essentials = keyFacts(details, detail.surface_m2, detail.available_from);
  const services = serviceFacts(details, detail.amenities);
  const rented = Boolean(detail.rented_at);
  const isNew = isRecent(detail.published_at, 7);
  const priceLabel = `${formatFcfa(detail.price)}${formatPricePeriodSuffix(detail.price_period)}`;

  return (
    <main className={`mx-auto flex w-full max-w-[1160px] flex-col gap-5 px-4 pt-6 sm:px-6 ${LAUNCH_MODE ? "pb-28 lg:pb-18" : "pb-18"}`}>
      <Link href="/recherche" className="link inline-flex min-h-11 w-fit items-center">
        Retour aux résultats
      </Link>
      {rented && (
        <p role="status" className="rounded-[12px] bg-sand px-4 py-3 font-medium text-sand-ink">
          Ce bien a été loué. Sa page reste visible quelques jours : découvrez les biens similaires plus bas.
        </p>
      )}

      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2.2fr)_minmax(300px,1fr)]">
        <div className="flex min-w-0 flex-col gap-6">
          <PhotoGallery urls={detail.photo_urls} title={title} />
          {detail.panoramas && detail.panoramas.length > 0 && <VirtualTour panoramas={detail.panoramas} title={title} />}

          <header className="flex flex-col gap-2.5">
            <div className="flex flex-wrap gap-1.5">
              {detail.usage_class && <UsageBadge usageClass={detail.usage_class} />}
              {!LAUNCH_MODE && <IndiceChip value={detail.indice_immoafrica} />}
              {detail.has_tour && (
                <Badge tone="bg-forest-deep text-white">
                  <Rotate3d aria-hidden="true" size={14} className="mr-1" />
                  Visite 360°
                </Badge>
              )}
              {isNew && !rented && <Badge tone="bg-forest-tint text-forest-ink">Nouveau</Badge>}
              {detail.previous_price && !rented ? <Badge tone="bg-terracotta-tint text-terracotta-ink">Prix en baisse</Badge> : null}
            </div>
            <h1 className="title-page">{title}</h1>
            {detail.landmark && (
              <p className="flex items-center gap-1.5 text-[17px] font-semibold">
                <PinIcon />
                <span>{detail.landmark}</span>
              </p>
            )}
            <p className="text-ink-soft">
              <span>{place || "Localisation non communiquée"}</span>
              {propertyType && <span> · {propertyType}</span>}
            </p>
            <div className="flex flex-wrap items-center gap-x-4 gap-y-2 pt-1">
              <FavoriteButton listingId={detail.id} withLabel className="btn btn-secondary min-h-10 py-2" />
              <ShareListing title={title} price={priceLabel} listingId={detail.id} />
              {(detail.views_7d ?? 0) >= 3 && (
                <span className="inline-flex items-center gap-1.5 text-sm text-ink-soft">
                  <Eye aria-hidden="true" size={16} />
                  Vue par {detail.views_7d} personnes cette semaine
                </span>
              )}
            </div>
            {/* Sur téléphone, le bloc de contact est plus bas : on y mène directement (la barre du bas suffit en lancement). */}
            {!LAUNCH_MODE && (
              <a href="#contact" className="btn btn-primary mt-2 lg:hidden">
                Prix et contact
              </a>
            )}
          </header>

          {essentials.length > 0 && (
            <section aria-labelledby="essentiel-title" className="card flex flex-col gap-4 p-6">
              <h2 id="essentiel-title" className="font-serif text-xl font-semibold">
                L’essentiel
              </h2>
              <FactGrid facts={essentials} />
            </section>
          )}

          <section aria-labelledby="description-title" className="card flex flex-col gap-4 p-6">
            <h2 id="description-title" className="title-section">
              Description
            </h2>
            <p className="whitespace-pre-line text-ink-soft">{detail.description ?? "Aucune description disponible."}</p>
            {services.length > 0 && (
              <>
                <h3 className="font-serif text-xl font-semibold">Équipements et services</h3>
                <FactGrid facts={services} />
              </>
            )}
          </section>

          {!rented && <NearbyPlaces listingId={detail.id} />}

          {!LAUNCH_MODE && <InspectionSection detail={detail} inspection={inspection} />}
        </div>

        <aside className="flex flex-col gap-5">
          <section id="contact" aria-label="Prix et contact" className="card flex flex-col gap-3 p-6">
            {detail.previous_price ? (
              <p className="text-[15px] text-ink-soft">
                <span className="line-through">{formatFcfa(detail.previous_price)}</span>
                <span className="ml-2 font-semibold text-terracotta-ink">Prix en baisse</span>
              </p>
            ) : null}
            <p className="font-mono text-[26px] font-semibold leading-tight">
              <span>{formatFcfa(detail.price)}</span>
              <span className="ml-1 font-sans text-[15px] font-normal text-ink-soft">{formatPricePeriodSuffix(detail.price_period)}</span>
            </p>
            {detail.charges !== null && detail.charges > 0 && (
              <p className="text-[15px] text-ink-soft">Charges : {formatFcfa(detail.charges)} par mois</p>
            )}
            {(details.advance_months ?? 0) > 0 && (
              <p className="text-[15px] text-ink-soft">Avance demandée : {details.advance_months} mois de loyer</p>
            )}
            {rented ? (
              <div className="flex flex-col gap-3 rounded-[12px] bg-sand p-4">
                <p className="font-semibold">Ce bien vient d’être loué.</p>
                <p className="text-[15px] text-ink-soft">D’autres biens proches vous attendent, juste en dessous.</p>
                <a href="#similaires" className="btn btn-primary">
                  Voir des biens similaires
                </a>
              </div>
            ) : LAUNCH_MODE ? (
              <LaunchContact
                listingId={detail.id}
                whatsappMessage={whatsappMessage}
                callbackTitle="Être rappelé pour ce bien"
                defaultMessage="Je souhaite visiter ce bien."
              />
            ) : (
              <>
                {detail.price_period === "month" && <ApplyLink listingId={detail.id} />}
                {bookable && detail.price !== null && (
                  <StayPicker listingId={detail.id} price={detail.price} blocked={blockedRanges} today={todayInDouala()} />
                )}
                {detail.owner_id ? (
                  <ContactOwner listingId={detail.id} ownerId={detail.owner_id} secondary={detail.price_period === "month" || bookable} />
                ) : null}
                {bookable && (
                  <p className="hint">
                    Le propriétaire a 24 heures pour répondre. Sans réponse, la réservation est annulée et rien n’est débité.
                  </p>
                )}
              </>
            )}
          </section>

          <CostSummary detail={detail} />

          {LAUNCH_MODE ? (
            <section aria-labelledby="owner-title" className="card flex flex-col gap-3 p-6">
              <h2 id="owner-title" className="font-serif text-xl font-semibold">
                Annonce suivie par ImmoAfrica
              </h2>
              <p className="text-[15px] text-ink-soft">
                Notre équipe a reçu ce bien de son propriétaire et organise les visites. Écrivez-nous ou laissez votre numéro : nous vous répondons rapidement.
              </p>
            </section>
          ) : detail.owner && (
            <section aria-labelledby="owner-title" className="card flex flex-col gap-3 p-6">
              <h2 id="owner-title" className="font-serif text-xl font-semibold">
                Le propriétaire
              </h2>
              <p>
                <strong className="block">{detail.owner.display_name}</strong>
                <span className="text-[15px] text-ink-soft">
                  {detail.owner.identity_verified ? "Identité confirmée" : "Identité pas encore vérifiée"}
                </span>
              </p>
              <p className="text-[15px] text-ink-soft">Son numéro s’affiche une fois votre demande acceptée.</p>
            </section>
          )}
        </aside>
      </div>
      {similar.length > 0 && (
        <section id="similaires" aria-labelledby="similaires-title" className="flex scroll-mt-6 flex-col gap-4 pt-6">
          <h2 id="similaires-title" className="title-section">
            {rented ? "Biens similaires disponibles" : "Vous aimerez aussi"}
          </h2>
          <ul className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {similar.map((item) => (
              <li key={item.id}>
                <ListingCard listing={item} layout="tile" />
              </li>
            ))}
          </ul>
        </section>
      )}
      {LAUNCH_MODE && !rented && (
        <MobileContactBar price={`${formatFcfa(detail.price)}${formatPricePeriodSuffix(detail.price_period)}`} whatsappMessage={whatsappMessage} />
      )}
    </main>
  );
}
