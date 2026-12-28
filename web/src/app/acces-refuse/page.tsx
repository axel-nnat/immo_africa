import type { Metadata } from "next";
import Link from "next/link";

export const metadata: Metadata = { title: "Accès réservé — ImmoAfrica" };

export default function ForbiddenPage() {
  return (
    <main className="mx-auto flex w-full max-w-[600px] flex-col gap-4 px-4 py-16 sm:px-6">
      <h1 className="title-page">Votre compte ne donne pas accès à cette page</h1>
      <p className="text-ink-soft">
        Seuls les comptes propriétaire et agent publient des annonces, et seule l’équipe ImmoAfrica les vérifie. Pour
        publier un bien, connectez-vous avec le numéro d’un compte propriétaire.
      </p>
      <Link href="/recherche" className="btn btn-primary self-start">
        Voir les annonces
      </Link>
    </main>
  );
}
