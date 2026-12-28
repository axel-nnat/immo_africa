import Link from "next/link";

/** Onglets d'une page : chacun a sa propre adresse, le premier étant l'adresse nue. */
export function TabLinks({ path, tabs, current }: { path: string; tabs: readonly (readonly [string, string])[]; current: string }) {
  return (
    <nav aria-label="Rubriques" className="flex flex-wrap gap-2">
      {tabs.map(([value, label], index) => (
        <Link
          key={value}
          href={index === 0 ? path : `${path}?onglet=${value}`}
          aria-current={value === current ? "page" : undefined}
          className={`inline-flex min-h-11 items-center rounded-full border px-[18px] py-2 text-[15px] font-semibold ${
            value === current ? "border-forest bg-forest text-white" : "border-control bg-surface text-[#3d4349] hover:border-forest"
          }`}
        >
          {label}
        </Link>
      ))}
    </nav>
  );
}

export function parseTab<T extends string>(value: string | string[] | undefined, tabs: readonly (readonly [T, string])[]): T {
  return tabs.find(([tab]) => tab === value)?.[0] ?? tabs[0][0];
}
