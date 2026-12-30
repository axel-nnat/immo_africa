import { ArrowRight, BadgeCheck, Camera, PhoneCall, Sparkles } from "lucide-react";
import Link from "next/link";
import { SiWhatsapp } from "react-icons/si";
import { LAUNCH_MODE, whatsappLink } from "@/lib/launch";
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
  ["Écrivez-nous", "Sur WhatsApp, ou laissez votre numéro : nous vous rappelons."],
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
  { Icon: Camera, title: "Photos du vrai bien", text: "Pas d’images prises sur Internet : les photos viennent du propriétaire et montrent le bien tel qu’il est." },
  { Icon: BadgeCheck, title: "Prix clairs, en FCFA", text: "Le loyer, les charges et la caution sont affichés. Aucun frais n’est demandé sur le site." },
];

/** Tant qu'aucune annonce n'est en ligne : on l'annonce franchement, avec une suite possible. */
function FirstListingsSoon() {
  const whatsapp = whatsappLink("Bonjour ImmoAfrica, prévenez-moi quand de nouvelles annonces sont en ligne. Je cherche : ");
  return (
    <div className="card flex flex-col items-start gap-4 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
      <div className="flex items-start gap-4">
        <span className="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-ocre-tint text-ocre-ink">
          <Sparkles aria-hidden="true" size={24} />
        </span>
        <div className="flex flex-col gap-1">
          <h3 className="text-lg font-semibold">Les premières annonces arrivent</h3>
          <p className="text-ink-soft">Dites-nous ce que vous cherchez : nous vous prévenons dès qu’un bien correspond.</p>
        </div>
      </div>
      <div className="flex flex-wrap gap-3">
        {whatsapp && (
          <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
            <SiWhatsapp aria-hidden="true" size={18} />
            Être prévenu
          </a>
        )}
        <Link href="/proposer-un-bien" className="btn btn-secondary">
          Proposer mon bien
        </Link>
      </div>
    </div>
  );
}

export default async function Home() {
  const featured = await featuredListings();

  return (
    <main>
      <section className="overflow-hidden bg-mist">
        <div className="mx-auto flex max-w-[1160px] flex-col gap-5 px-4 pb-6 pt-7 sm:gap-7 sm:px-6 sm:pt-16">
          <h1 className="max-w-[17ch] font-serif text-[clamp(32px,5.2vw,64px)] font-semibold leading-[1.05] tracking-[-0.015em]">
            Donnez un repère, trouvez votre logement.
          </h1>
          {/* Sur téléphone, une phrase courte : la recherche reste visible dès l'ouverture. */}
          <p className="text-[17px] text-[#3d4349] sm:hidden">Cherchez par carrefour, marché ou quartier. Prix en FCFA.</p>
          <p className="hidden max-w-[56ch] text-[19px] text-[#3d4349] sm:block">
            Un carrefour, un marché, une pharmacie : cherchez comme vous donnez votre adresse. Les annonces sont relues
            avant d’être publiées et les prix sont en FCFA.
          </p>
          <HomeSearch />
        </div>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src="/illustrations/rue.svg"
          alt="Rue de Douala dessinée : commerces, immeubles, palmiers et taxis jaunes"
          width={1600}
          height={520}
          className="block h-auto min-h-[200px] w-full object-cover object-bottom"
        />
      </section>

      <div className="mx-auto flex max-w-[1160px] flex-col gap-16 px-4 py-14 sm:gap-20 sm:px-6 sm:py-18">
        <section className="flex flex-col gap-6">
          <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
            <h2 className="font-serif text-[28px] font-semibold leading-tight sm:text-[32px]">
              {LAUNCH_MODE ? "Dernières annonces" : "Pour habiter, travailler ou recevoir"}
            </h2>
            {featured.length > 0 && (
              <Link href="/recherche" className="link inline-flex items-center gap-1">
                Voir toutes les annonces
                <ArrowRight aria-hidden="true" size={16} />
              </Link>
            )}
          </div>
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

        {LAUNCH_MODE ? (
          <section className="flex flex-col gap-6">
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
