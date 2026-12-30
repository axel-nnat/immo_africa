import type { Metadata } from "next";
import { LaunchContact } from "@/components/listings/LaunchContact";
import { pageMetadata } from "@/lib/seo";

// Rendue à chaque visite : le numéro WhatsApp n'est connu qu'au démarrage du serveur.
export const dynamic = "force-dynamic";

export const metadata: Metadata = pageMetadata({
  title: "Qui sommes-nous ? — ImmoAfrica",
  description: "ImmoAfrica aide à trouver un logement, un local ou une salle au Cameroun, avec des annonces vérifiées par notre équipe.",
  path: "/a-propos",
});

export default function AboutPage() {
  return (
    <main className="mx-auto flex w-full max-w-[760px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <header className="flex flex-col gap-2">
        <h1 className="title-page">Qui sommes-nous ?</h1>
      </header>

      <section className="flex flex-col gap-3 text-ink-soft">
        <p>
          ImmoAfrica aide à trouver un logement, un local commercial ou un lieu de réception au Cameroun, en commençant par
          Douala, Yaoundé et Kribi.
        </p>
        <p>
          Le site est en phase de lancement. Les propriétaires nous confient leurs biens, nous publions les annonces et nous
          mettons en relation les personnes intéressées avec eux. Aucun paiement ne se fait sur le site pour l’instant.
        </p>
        <p>
          Les informations que vous nous laissez (nom, numéro, message) servent uniquement à vous recontacter. Pour les faire
          supprimer, écrivez-nous.
        </p>
        <p className="text-sm">
          Photos de la page d’accueil :{" "}
          <a href="https://unsplash.com" target="_blank" rel="noopener noreferrer" className="link">
            Unsplash
          </a>
          , libres de droits.
        </p>
      </section>

      <section id="contact" className="card flex scroll-mt-6 flex-col gap-4 p-6">
        <h2 className="title-section">Nous contacter</h2>
        <LaunchContact whatsappMessage="Bonjour ImmoAfrica, j’ai une question." callbackTitle="Être rappelé" />
      </section>
    </main>
  );
}
