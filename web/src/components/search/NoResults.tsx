import Link from "next/link";

export function NoResults() {
  return (
    <div className="card flex flex-col items-start gap-3 p-6">
      <h2 className="title-section">Aucune annonce ne correspond</h2>
      <p className="text-ink-soft">Essayez un autre repère, une autre ville ou un budget plus large.</p>
      <Link href="/recherche" className="btn btn-secondary">
        Effacer les filtres
      </Link>
    </div>
  );
}
