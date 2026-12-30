import type { ReactNode } from "react";
import type { UsageClass } from "@/lib/types";

const USAGE_CLASS_STYLES: Record<UsageClass, { tone: string; label: string }> = {
  residential: { tone: "bg-forest-tint text-forest-ink", label: "Ménage" },
  business: { tone: "bg-indigo-tint text-indigo", label: "Business" },
  event: { tone: "bg-ocre-tint text-ocre-ink", label: "Évènement" },
};

export function Badge({ tone, children }: { tone: string; children: ReactNode }) {
  return (
    <span className={`inline-flex items-center rounded-full px-[11px] py-1 text-[13px] font-semibold leading-[1.4] ${tone}`}>
      {children}
    </span>
  );
}

export function UsageBadge({ usageClass }: { usageClass: UsageClass }) {
  const style = USAGE_CLASS_STYLES[usageClass];
  return <Badge tone={style.tone}>{style.label}</Badge>;
}

export function IndiceChip({ value }: { value: number | string | null }) {
  return (
    <Badge tone="bg-sand text-sand-ink">
      {value === null ? "Inspection à venir" : `Indice ${Math.round(Number(value))}/100`}
    </Badge>
  );
}

export function BoostedBadge() {
  return <Badge tone="bg-ocre-tint text-ocre-ink">En avant</Badge>;
}

const NOTICE_TONES = {
  success: "bg-forest-tint text-forest-ink",
  warning: "bg-ocre-tint text-ocre-ink",
  error: "bg-terracotta-tint text-terracotta-ink",
  neutral: "bg-sand text-sand-ink",
} as const;

export function Notice({ tone, children }: { tone: keyof typeof NOTICE_TONES; children: ReactNode }) {
  return (
    <p role={tone === "error" ? "alert" : "status"} className={`rounded-[10px] px-4 py-3.5 font-medium ${NOTICE_TONES[tone]}`}>
      {children}
    </p>
  );
}

/** Bouton-pastille à deux états : usage, type de bien, équipements, filtres. */
export function ChoiceChip({ active, onClick, children }: { active: boolean; onClick: () => void; children: ReactNode }) {
  return (
    <button
      type="button"
      aria-pressed={active}
      onClick={onClick}
      className={`min-h-11 shrink-0 whitespace-nowrap rounded-full border px-[18px] py-2 text-[15px] font-semibold transition-colors ${
        active ? "border-forest bg-forest text-white" : "border-control bg-surface text-[#3d4349] hover:border-forest"
      }`}
    >
      {children}
    </button>
  );
}
