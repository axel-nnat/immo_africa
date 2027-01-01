import type { Metadata } from "next";
import { PublishForm } from "@/components/publish/PublishForm";
import { Notice } from "@/components/primitives";
import { requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Publier une annonce — ImmoAfrica" };

export default async function PublishPage() {
  const { user } = await requireUser("/publier", PUBLISHER_ROLES);
  const uncertifiedAgent = user.role === "agent" && user.agent_certification_status !== "certified";

  return (
    <main className="mx-auto flex w-full max-w-[860px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Publier une annonce</h1>
        <p className="text-ink-soft">6 étapes : le bien, l’emplacement, le prix, les photos, la visite 360° (facultative) et la relecture.</p>
      </div>
      {uncertifiedAgent ? (
        <Notice tone="warning">
          Votre compte agent doit être certifié par l’équipe ImmoAfrica avant de publier. Vous pourrez créer vos annonces
          dès que ce sera fait.
        </Notice>
      ) : (
        <PublishForm listing={null} />
      )}
    </main>
  );
}
