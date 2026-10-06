import Link from "next/link";
import type { GroupedSearchResponse, UsageClass } from "@/lib/types";
import { ListingCard } from "./ListingCard";
import { UsageBadge } from "@/components/primitives";

const CLASS_ORDER: UsageClass[] = ["residential", "business", "event"];

export function GroupedResults({ response, currentSearchParams }: { response: GroupedSearchResponse; currentSearchParams: URLSearchParams }) {
  function seeAllHref(usageClass: UsageClass): string { const params = new URLSearchParams(currentSearchParams); params.set("usage_class", usageClass); params.delete("page"); return `/recherche?${params.toString()}`; }
  return <div className="flex flex-col gap-6">{CLASS_ORDER.map((usageClass) => { const group = response.grouped_by_usage_class[usageClass]; if (!group || group.total === 0) return null; return <section key={usageClass} className="flex flex-col gap-3"><div className="flex items-center justify-between"><div className="flex items-center gap-2"><UsageBadge usageClass={usageClass} /><span className="font-mono text-sm text-ink-soft">{group.total}</span></div><Link href={seeAllHref(usageClass)} className="text-sm font-medium text-forest hover:underline">Voir tout</Link></div><div className="flex flex-col gap-2">{group.results.map((listing) => <ListingCard key={listing.id} listing={listing} compact />)}</div></section>; })}{CLASS_ORDER.every((usageClass) => (response.grouped_by_usage_class[usageClass]?.total ?? 0) === 0) && <div className="rounded-[14px] border border-hairline bg-surface p-6 text-center"><p className="text-sm text-ink-soft">Aucune annonce publiée ne correspond à cette recherche pour l&rsquo;instant.</p></div>}</div>;
}
