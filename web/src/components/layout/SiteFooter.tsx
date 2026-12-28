import Link from "next/link";

const COLUMNS = [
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

export function SiteFooter() {
  return (
    <footer className="mt-auto bg-forest-deep text-[15px] text-[#d5e4de]">
      <div className="mx-auto grid max-w-[1160px] gap-7 px-4 py-10 sm:grid-cols-3 sm:px-6">
        <div className="flex flex-col gap-2">
          <strong className="font-serif text-[21px] font-semibold text-white">ImmoAfrica</strong>
          <span>Bâtir l’avenir de l’habitat en Afrique. Douala, Yaoundé, Kribi.</span>
        </div>
        {COLUMNS.map((column) => (
          <nav key={column.title} aria-label={column.title} className="flex flex-col">
            <strong className="pb-1 text-white">{column.title}</strong>
            {column.links.map(([href, label]) => (
              <Link key={href} href={href} className="inline-flex min-h-9 items-center hover:text-white hover:underline">
                {label}
              </Link>
            ))}
          </nav>
        ))}
      </div>
    </footer>
  );
}
