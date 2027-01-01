import { ArrowRight, BadgeCheck, Camera, PhoneCall, Rotate3d, Sparkles } from "lucide-react";
import Link from "next/link";
import { WhatsappButton } from "@/components/WhatsappButton";
import { LAUNCH_MODE } from "@/lib/launch";
import { HeroSlideshow } from "@/components/home/HeroSlideshow";
import { HomeSearch } from "@/components/search/HomeSearch";
import { ListingCard } from "@/components/search/ListingCard";
import { ScoreBars } from "@/components/listings/ScoreBars";
import { searchListings } from "@/lib/api";
import { FEES } from "@/lib/fees";
import { formatFcfa } from "@/lib/format";
import { isGroupedResponse, type ListingSearchResult } from "@/lib/types";

export const dynamic = "force-dynamic";

const EXAMPLE_SCORES = {
  emplacement_quartier: 88,
  securite_surveillance: 82,
  etat_batiment: 85,
  equipements_services: 80,
  environnement_cadre_vie: 86,
  accessibilite_transport: 84,
};

const FULL_STEPS = [
  ["Cherchez", "Par repère, quartier ou budget. Aucun compte n’est nécessaire pour regarder."],
  ["Posez vos questions", "Écrivez au propriétaire. Votre numéro reste masqué au début."],
  ["Déposez un dossier", "CNI et justificatifs de revenus, envoyés une seule fois."],
  ["Signez et emménagez", "La caution reste bloquée jusqu’à la fin du bail."],
];

const LAUNCH_STEPS = [
  ["Cherchez", "Par repère, quartier ou budget. Aucun compte n’est nécessaire."],
  ["Écrivez-nous", "Sur WhatsApp, ou laissez votre numéro et nous vous rappelons."],
  ["Visitez", "Nous organisons la visite avec le propriétaire."],
  ["Emménagez", "Vous signez directement avec le propriétaire."],
];

const STEPS = LAUNCH_MODE ? LAUNCH_STEPS : FULL_STEPS;

const FEE_ROWS = [
  ["Frais de dossier", ...feeCells(FEES.application, formatFcfa)],
  ["Rédaction du bail", ...feeCells(FEES.lease, formatFcfa)],
  ["Réservation à la journée", ...feeCells(FEES.booking, (value) => `${value} %`)],
];

function feeCells(fee: { total: number; seeker: number; owner: number }, format: (value: number) => string): string[] {
  return [fee.total, fee.seeker, fee.owner].map(format);
}

/** Annonces avec visite 360° : notre point fort, mis en avant sur l'accueil. */
async function tourListings(): Promise<ListingSearchResult[]> {
  try {
    const response = await searchListings({ has_tour: true, per_group: 3 });
    const results = isGroupedResponse(response)
      ? Object.values(response.grouped_by_usage_class).flatMap((group) => group.results)
      : response.results;
    return results.slice(0, 3);
  } catch {
    return [];
  }
}

/** Une annonce par usage, complétée avec les suivantes. L'accueil s'affiche même si l'API est en panne. */
async function featuredListings(): Promise<ListingSearchResult[]> {
  try {
    const response = await searchListings({ per_group: 3 });
    if (!isGroupedResponse(response)) return response.results.slice(0, 3);
    const groups = Object.values(response.grouped_by_usage_class).map((group) => group.results);
    return [0, 1, 2].flatMap((rank) => groups.flatMap((group) => group[rank] ?? [])).slice(0, 3);
  } catch (error) {
    console.error("Annonces de l’accueil indisponibles.", error);
    return [];
  }
}

const TRUST_POINTS = [
  { Icon: PhoneCall, title: "Vérifiées par téléphone", text: "Nous appelons chaque propriétaire pour confirmer le bien, son prix et sa disponibilité avant de publier." },
  { Icon: Camera, title: "De vraies photos", text: "Les photos viennent du propriétaire et montrent le bien tel qu’il est." },
  { Icon: BadgeCheck, title: "Des prix clairs", text: "Le loyer, les charges et la caution sont affichés. Rien n’est à payer sur le site." },
];

/** Tant qu'aucune annonce n'est en ligne : on l'annonce franchement, avec une suite possible. */
function FirstListingsSoon() {
  return (
    <div className="card flex flex-col items-start gap-4 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
      <div className="flex items-start gap-4">
        <span className="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ocre-tint text-ocre-ink">
          <Sparkles aria-hidden="true" size={24} />
        </span>
        <div className="flex flex-col gap-1">
          <h2 className="text-lg font-semibold">Les premières annonces arrivent</h2>
          <p className="text-ink-soft">Dites-nous ce que vous cherchez : nous vous prévenons dès qu’un bien correspond.</p>
        </div>
      </div>
      <div className="flex flex-wrap gap-3">
        <WhatsappButton message={"Bonjour ImmoAfrica, prévenez-moi quand de nouvelles annonces sont en ligne. Je cherche : "} label="Être prévenu" />
        <Link href="/proposer-un-bien" className="btn btn-secondary">
          Proposer mon bien
        </Link>
      </div>
    </div>
  );
}

export default async function Home() {
  const [featured, tours] = await Promise.all([featuredListings(), tourListings()]);

  return (
    <main>
      <section className="relative isolate overflow-hidden">
        <HeroSlideshow />
        <div className="relative mx-auto flex max-w-[1160px] flex-col gap-5 px-4 pb-20 pt-10 sm:gap-7 sm:px-6 sm:pb-28 sm:pt-24">
          <h1 className="hero-rise max-w-[17ch] font-serif text-[clamp(34px,5.2vw,66px)] font-semibold leading-[1.05] tracking-[-0.015em] text-white [text-shadow:0_2px_24px_rgba(0,0,0,0.35)]">
            Donnez un repère, trouvez votre logement.
          </h1>
          {/* Sur téléphone, une phrase courte : la recherche reste visible dès l'ouverture. */}
          <p className="hero-rise text-[17px] text-white/90 [animation-delay:120ms] sm:hidden">Cherchez par carrefour, marché ou quartier.</p>
          <p className="hero-rise hidden max-w-[56ch] text-[19px] text-white/90 [animation-delay:120ms] sm:block">
            Un carrefour, un marché, une pharmacie : cherchez comme vous donnez votre adresse. Chaque annonce est
            vérifiée avant d’être publiée.
          </p>
          <div className="hero-rise [animation-delay:240ms]">
            <HomeSearch />
          </div>
        </div>
      </section>

      <div className="mx-auto flex max-w-[1160px] flex-col gap-16 px-4 py-14 sm:gap-20 sm:px-6 sm:py-18">
        <section className="flex flex-col gap-6">
          {featured.length > 0 && (
            <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
              <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">
                {LAUNCH_MODE ? "Dernières annonces" : "Pour habiter, travailler ou recevoir"}
              </h2>
              <Link href="/recherche" className="link inline-flex items-center gap-1">
                Voir toutes les annonces
                <ArrowRight aria-hidden="true" size={16} />
              </Link>
            </div>
          )}
          {featured.length > 0 ? (
            <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {featured.map((listing) => (
                <ListingCard key={listing.id} listing={listing} layout="tile" />
              ))}
            </div>
          ) : (
            <FirstListingsSoon />
          )}
        </section>

        {tours.length > 0 && (
          <section aria-labelledby="visites-360" className="-mx-4 flex flex-col gap-6 bg-forest-deep px-4 py-10 text-white sm:mx-0 sm:rounded-[24px] sm:px-10 sm:py-12">
            <div className="flex flex-wrap items-end justify-between gap-4">
              <div className="flex max-w-[52ch] flex-col gap-2">
                <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-[0.12em]">
                  <Rotate3d aria-hidden="true" size={14} />
                  Visite 360°
                </span>
                <h2 id="visites-360" className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">
                  Visitez avant de vous déplacer
                </h2>
                <p className="text-white/80">Entrez dans chaque pièce depuis votre téléphone, regardez tout autour, puis venez visiter seulement si le bien vous plaît.</p>
              </div>
              <Link href="/recherche?has_tour=1" className="btn bg-white text-forest-deep hover:bg-white/90">
                Toutes les visites 360°
                <ArrowRight aria-hidden="true" size={16} />
              </Link>
            </div>
            <div className="grid gap-6 text-ink sm:grid-cols-2 lg:grid-cols-3">
              {tours.map((listing) => (
                <ListingCard key={listing.id} listing={listing} layout="tile" />
              ))}
            </div>
          </section>
        )}

        {LAUNCH_MODE ? (
          <section id="engagements" className="flex scroll-mt-6 flex-col gap-6">
            <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">Des annonces suivies par notre équipe</h2>
            <ul className="grid gap-4 sm:grid-cols-3">
              {TRUST_POINTS.map(({ Icon, title, text }) => (
                <li key={title} className="card flex flex-col gap-3 p-6">
                  <span className="grid h-11 w-11 place-items-center rounded-full bg-forest-tint text-forest">
                    <Icon aria-hidden="true" size={22} />
                  </span>
                  <h3 className="text-lg font-semibold">{title}</h3>
                  <p className="text-ink-soft">{text}</p>
                </li>
              ))}
            </ul>
          </section>
        ) : (
          <section className="grid items-center gap-8 lg:grid-cols-2 lg:gap-12">
            <div className="flex flex-col gap-4">
              <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">
                Quelqu’un est passé voir avant vous
              </h2>
              <p className="text-lg text-ink-soft">
                Un inspecteur visite le bien et vérifie 47 points, du quartier à l’état du bâtiment. Le résultat devient
                l’Indice ImmoAfrica, une note sur 100 affichée avec les points à surveiller.
              </p>
              <p className="text-ink-soft">Un bien pas encore inspecté l’indique clairement.</p>
            </div>
            <div className="card flex flex-col gap-4 p-6">
              <div className="flex items-baseline justify-between gap-4">
                <strong>Exemple de note</strong>
                <span className="text-[34px] font-semibold tabular-nums text-indigo">
                  84<span className="text-base">/100</span>
                </span>
              </div>
              <ScoreBars scores={EXAMPLE_SCORES} />
            </div>
          </section>
        )}

        <section className="flex flex-col gap-6">
          <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">Louer, du premier clic à la remise des clés</h2>
          <ol className="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {STEPS.map(([title, text], index) => (
              <li key={title} className="flex flex-col gap-2">
                <span className="grid h-8 w-8 place-items-center rounded-full bg-forest text-sm font-semibold text-white">{index + 1}</span>
                <h3 className="text-lg font-semibold">{title}</h3>
                <p className="text-ink-soft">{text}</p>
              </li>
            ))}
          </ol>
        </section>

        {!LAUNCH_MODE && (
        <section className="flex flex-col gap-6">
          <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">Tous les frais, écrits d’avance</h2>
          <div className="card overflow-x-auto px-6 py-3">
            <table className="data-table">
              <thead>
                <tr>
                  <th scope="col">Service</th>
                  <th scope="col">Total</th>
                  <th scope="col">Vous payez</th>
                  <th scope="col">Le propriétaire paie</th>
                </tr>
              </thead>
              <tbody>
                {FEE_ROWS.map(([service, ...amounts]) => (
                  <tr key={service}>
                    <th scope="row">{service}</th>
                    {amounts.map((amount, index) => (
                      <td key={index} className="whitespace-nowrap font-mono">
                        {amount}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </section>
        )}

        <section className="flex flex-wrap items-center justify-between gap-6 rounded-[18px] bg-forest p-7 text-white sm:p-10">
          <div className="flex max-w-[56ch] flex-col gap-2">
            <h2 className="font-serif text-[28px] font-semibold leading-tight">Vous avez un bien à louer ?</h2>
            <p className="text-[#d5e4de]">
              {LAUNCH_MODE
                ? "Envoyez-nous ses photos, son prix et son repère. Nous publions l’annonce gratuitement et vous transmettons les personnes intéressées."
                : "Décrivez-le, indiquez son repère, ajoutez vos photos. Notre équipe relit l’annonce, puis elle apparaît dans les résultats."}
            </p>
          </div>
          <Link href={LAUNCH_MODE ? "/proposer-un-bien" : "/publier"} className="btn border-ocre bg-ocre text-ink hover:bg-[#d99a3b]">
            {LAUNCH_MODE ? "Proposer mon bien" : "Publier une annonce"}
          </Link>
        </section>
      </div>
    </main>
  );
}
