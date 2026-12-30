import type { Metadata } from "next";
import { LoginForm } from "@/components/auth/LoginForm";
import { LaunchContact } from "@/components/listings/LaunchContact";
import { LAUNCH_MODE } from "@/lib/launch";
import { safeNextPath } from "@/lib/session/types";

export const metadata: Metadata = { title: LAUNCH_MODE ? "Nous contacter — ImmoAfrica" : "Connexion — ImmoAfrica" };
// Rendue à chaque visite : le numéro WhatsApp n'est connu qu'au démarrage du serveur.
export const dynamic = "force-dynamic";

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ next?: string | string[] }> }) {
  const { next } = await searchParams;

  // Pendant le lancement, pas d'espace client : un visiteur arrivé ici nous joint directement.
  if (LAUNCH_MODE) {
    return (
      <main className="mx-auto w-full max-w-[600px] px-4 pb-18 pt-8 sm:px-6">
        <section className="card flex flex-col gap-5 p-6 sm:p-9">
          <div className="flex flex-col gap-2">
            <h1 className="title-page">Parlons de votre projet</h1>
            <p className="text-ink-soft">Écrivez-nous sur WhatsApp ou laissez votre numéro : nous vous répondons rapidement.</p>
          </div>
          <LaunchContact whatsappMessage="Bonjour ImmoAfrica, j’ai une question." callbackTitle="Être rappelé" />
        </section>
      </main>
    );
  }

  return (
    <main className="mx-auto w-full max-w-[600px] px-4 pb-18 pt-8 sm:px-6">
      <LoginForm nextPath={safeNextPath(typeof next === "string" ? next : null)} />
    </main>
  );
}
