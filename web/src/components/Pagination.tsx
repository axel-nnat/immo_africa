import Link from "next/link";

export function parsePage(value: string | string[] | undefined): number {
  return Math.max(1, Number.parseInt(String(value ?? "1"), 10) || 1);
}

export function Pagination({ path, page, lastPage, query = "" }: { path: string; page: number; lastPage: number; query?: string }) {
  if (lastPage <= 1) return null;
  return (
    <nav aria-label="Pagination" className="flex items-center justify-center gap-3">
      {page > 1 && (
        <Link className="btn btn-secondary" href={`${path}?${query}page=${page - 1}`}>
          Précédent
        </Link>
      )}
      <span className="text-ink-soft">
        Page {page} sur {lastPage}
      </span>
      {page < lastPage && (
        <Link className="btn btn-secondary" href={`${path}?${query}page=${page + 1}`}>
          Suivant
        </Link>
      )}
    </nav>
  );
}
