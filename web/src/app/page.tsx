import Link from "next/link";

export default function Home() {
  return (
    <main className="flex flex-1 flex-col items-center justify-center gap-6 px-4 text-center">
      <h1 className="font-serif text-3xl font-medium text-ink sm:text-4xl">ImmoAfrica</h1>
      <p className="max-w-md text-ink-soft">
        Bâtir l&rsquo;avenir de l&rsquo;habitat en Afrique — Douala, Yaoundé, Kribi.
      </p>
      <Link
        href="/recherche"
        className="rounded-full bg-forest px-6 py-3 text-sm font-medium text-white hover:bg-forest/90"
      >
        Rechercher un bien
      </Link>
    </main>
  );
}
