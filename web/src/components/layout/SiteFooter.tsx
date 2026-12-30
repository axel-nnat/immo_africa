import Link from "next/link";
import { LAUNCH_MODE } from "@/lib/launch";

const LAUNCH_COLUMNS = [
  {
    title: "Chercher",
    links: [
      ["/recherche", "Toutes les annonces"],
      ["/a-propos", "Qui sommes-nous ?"],
    ],
  },
  {
    title: "Louer mon bien",
    links: [
      ["/proposer-un-bien", "Proposer mon bien"],
      ["/a-propos#contact", "Nous contacter"],
    ],
  },
] as const;

const FULL_COLUMNS = [
  {
    title: "Chercher",
    links: [
      ["/recherche", "Toutes les annonces"],
      ["/mes-demandes", "Mes demandes"],
      ["/mon-bail", "Mon bail"],
      ["/profil", "Mon profil"],
    ],
  },
  {
    title: "Louer mon bien",
    links: [
      ["/publier", "Publier une annonce"],
      ["/mes-annonces", "Mes annonces"],
      ["/demandes-recues", "Demandes reçues"],
      ["/locations", "Locations"],
    ],
  },
] as const;

const COLUMNS = LAUNCH_MODE ? LAUNCH_COLUMNS : FULL_COLUMNS;

export function SiteFooter() {
  return (
    <footer className="mt-auto bg-forest-deep text-[15px] text-[#d5e4de]">
      <div className="mx-auto grid max-w-[1160px] grid-cols-2 gap-x-6 gap-y-5 px-4 py-7 sm:grid-cols-3 sm:gap-7 sm:px-6 sm:py-10">
        <div className="col-span-2 flex flex-col gap-1.5 sm:col-span-1 sm:gap-2">
          <strong className="font-serif text-[21px] font-semibold text-white">ImmoAfrica</strong>
          <span className="text-sm sm:text-[15px]">Bâtir l’avenir de l’habitat en Afrique. Douala, Yaoundé, Kribi.</span>
        </div>
        {COLUMNS.map((column) => (
          <nav key={column.title} aria-label={column.title} className="flex flex-col">
            <strong className="pb-1 text-white">{column.title}</strong>
            {column.links.map(([href, label]) => (
              <Link key={href} href={href} className="inline-flex min-h-10 items-center text-sm hover:text-white hover:underline sm:text-[15px]">
                {label}
              </Link>
            ))}
          </nav>
        ))}
      </div>
    </footer>
  );
}
