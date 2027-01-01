import type { Metadata } from "next";
import { FavoritesList } from "@/components/listings/FavoritesList";

export const metadata: Metadata = {
  title: "Mes favoris — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default function FavoritesPage() {
  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-6 px-4 pb-18 pt-8 sm:px-6">
      <div className="flex flex-col gap-2">
        <h1 className="title-page">Mes favoris</h1>
        <p className="text-ink-soft">Les annonces que vous avez gardées, sur ce téléphone ou cet ordinateur.</p>
      </div>
      <FavoritesList />
    </main>
  );
}
