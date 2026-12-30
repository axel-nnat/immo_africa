import type { Metadata } from "next";
import { LaunchContact } from "@/components/listings/LaunchContact";
import { pageMetadata } from "@/lib/seo";

// Rendue à chaque visite : le numéro WhatsApp n'est connu qu'au démarrage du serveur.
export const dynamic = "force-dynamic";

export const metadata: Metadata = pageMetadata({
  title: "Proposer mon bien — ImmoAfrica",
  description: "Confiez-nous votre logement, local ou salle : nous publions l’annonce gratuitement et vous transmettons les personnes intéressées.",
  path: "/proposer-un-bien",
});

const STEPS = [
  ["Envoyez-nous votre bien", "Photos (bien éclairées), prix, quartier et un repère connu de tous."],
  ["Nous vérifions et publions", "Nous vous appelons pour confirmer les informations, puis l’annonce est en ligne."],
  ["Nous vous mettons en relation", "Nous vous présentons les personnes intéressées et vous choisissez avec qui organiser la visite."],
];

export default function ProposePropertyPage() {
  return (
    <main className="mx-auto flex w-full max-w-[760px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <header className="flex flex-col gap-2">
        <h1 className="title-page">Proposer mon bien</h1>
        <p className="text-ink-soft">
          Logement, local commercial ou lieu de réception : confiez-le-nous. La publication est gratuite pendant notre lancement.
        </p>
      </header>

      <ol id="etapes" className="flex scroll-mt-6 flex-col gap-4">
        {STEPS.map(([title, text], index) => (
          <li key={title} className="flex gap-4 border-l-2 border-forest pl-4">
            <span className="font-mono font-semibold text-forest">{index + 1}</span>
            <span className="flex flex-col gap-1">
              <strong>{title}</strong>
              <span className="text-ink-soft">{text}</span>
            </span>
          </li>
        ))}
      </ol>

      <section className="card flex flex-col gap-4 p-6">
        <h2 className="title-section">Nous contacter</h2>
        <LaunchContact
          whatsappMessage="Bonjour ImmoAfrica, je souhaite proposer un bien à louer. Voici les informations : type de bien, quartier, prix, et quelques photos."
          callbackTitle="Être rappelé par l’équipe"
          defaultMessage="Je souhaite proposer un bien à louer : "
        />
      </section>
    </main>
  );
}
