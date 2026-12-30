/**
 * Marque ImmoAfrica : un repère de carte dont le toit dessine le « A »
 * d'Africa. Le repère rappelle la recherche par repère, le toit l'habitat.
 * `tone="light"` : version claire, pour les fonds sombres (pied de page).
 */
type Tone = "dark" | "light";

const COLORS: Record<Tone, { pin: string; roof: string; text: string; accent: string }> = {
  dark: { pin: "#145c46", roof: "#fbf9f6", text: "text-ink", accent: "text-forest" },
  light: { pin: "#fbf9f6", roof: "#145c46", text: "text-white", accent: "text-[#e0a447]" },
};

export function LogoMark({ size = 36, className = "", tone = "dark" }: { size?: number; className?: string; tone?: Tone }) {
  const { pin, roof } = COLORS[tone];
  return (
    <svg aria-hidden="true" width={size} height={size} viewBox="0 0 48 48" className={className}>
      <path d="M24 46s-15-13.6-15-26a15 15 0 0 1 30 0c0 12.4-15 26-15 26Z" fill={pin} />
      <path d="M15.5 27.5 24 13.5l8.5 14" fill="none" stroke={roof} strokeWidth="3.4" strokeLinecap="round" strokeLinejoin="round" />
      <path d="M20.8 22.6h6.4" stroke="#e0a447" strokeWidth="3" strokeLinecap="round" />
    </svg>
  );
}

export function Logo({ className = "", tone = "dark" }: { className?: string; tone?: Tone }) {
  const { text, accent } = COLORS[tone];
  return (
    <span className={`inline-flex items-center gap-2 ${className}`}>
      <LogoMark tone={tone} />
      <span className={`font-serif text-[22px] font-semibold leading-none tracking-[-0.01em] ${text}`}>
        Immo<span className={accent}>Africa</span>
      </span>
    </span>
  );
}
