export default function ListingLoading() {
  return (
    <main className="mx-auto flex w-full max-w-5xl flex-col gap-5 px-4 py-6 sm:py-8" aria-label="Chargement de l’annonce">
      <div className="aspect-[4/3] animate-pulse rounded-[14px] bg-hairline" />
      <div className="h-36 animate-pulse rounded-[14px] bg-hairline" />
      <div className="h-28 animate-pulse rounded-[14px] bg-hairline" />
    </main>
  );
}
