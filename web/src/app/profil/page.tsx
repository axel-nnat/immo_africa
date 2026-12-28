import type { Metadata } from "next";
import { IdentityForm } from "@/components/profile/IdentityForm";
import { ProfileForm } from "@/components/profile/ProfileForm";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Mon profil — ImmoAfrica" };

export default async function ProfilePage() {
  const { user } = await requireUser("/profil");
  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Mon profil</h1>
      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
        <div className="flex min-w-0 flex-col gap-7">
          {user.role !== "admin" && <IdentityForm user={user} />}
          <ProfileForm user={user} />
        </div>
        {user.role !== "admin" && (
          <section className="card flex flex-col gap-3 p-6">
            <h2 className="title-section">Pourquoi vérifier ?</h2>
            <p>
              {user.role === "seeker"
                ? "Les propriétaires voient que vous êtes bien la personne qui écrit."
                : "Les locataires voient que vous êtes bien la personne qui loue."}
            </p>
            <p>Votre CNI n’est jamais montrée aux autres utilisateurs.</p>
          </section>
        )}
      </div>
    </main>
  );
}
