import type { UsageClass } from "@/lib/types";

const USAGE_CLASS_STYLES: Record<UsageClass, { bg: string; text: string; label: string }> = {
  residential: { bg: "bg-forest-tint", text: "text-forest", label: "Ménage" },
  business: { bg: "bg-indigo-tint", text: "text-indigo", label: "Business" },
  event: { bg: "bg-ocre-tint", text: "text-ocre", label: "Évènement" },
};

export function UsageBadge({ usageClass }: { usageClass: UsageClass }) {
  const style = USAGE_CLASS_STYLES[usageClass];
  return <span className={`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${style.bg} ${style.text}`}>{style.label}</span>;
}

export function IndiceChip({ value }: { value: number | null }) {
  if (value === null) return null;
  return <span className="inline-flex items-center gap-1 rounded-full border border-hairline bg-surface px-2.5 py-1 text-xs text-ink-soft"><span className="font-mono font-medium text-indigo">{value.toFixed(0)}</span><span>/100</span></span>;
}

export function BoostedBadge() {
  return <span className="inline-flex items-center rounded-full bg-ocre-tint px-2.5 py-1 text-xs font-medium text-ocre">En avant</span>;
}
