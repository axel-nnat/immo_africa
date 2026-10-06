import Link from "next/link";

export default function ListingNotFound() {
  return (
    <main className="mx-auto flex w-full max-w-3xl flex-1 flex-col items-center justify-center gap-3 px-4 py-16 text-center">
      <h1 className="font-serif text-2xl font-medium text-ink">Annonce introuvable</h1>
      <p className="text-sm text-ink-soft">Cette annonce n’est pas disponible ou n’a pas été publiée.</p>
      <Link href="/recherche" className="mt-2 rounded-full bg-forest px-5 py-2.5 text-sm font-medium text-white hover:bg-forest/90">
        Retour aux annonces
      </Link>
    </main>
  );
}
