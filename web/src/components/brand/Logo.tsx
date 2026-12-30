/**
 * Marque ImmoAfrica : un repère de carte dont le toit dessine le « A »
 * d'Africa. Le repère rappelle la recherche par repère, le toit l'habitat.
 */
export function LogoMark({ size = 36, className = "" }: { size?: number; className?: string }) {
  return (
    <svg aria-hidden="true" width={size} height={size} viewBox="0 0 48 48" className={className}>
      <path d="M24 46s-15-13.6-15-26a15 15 0 0 1 30 0c0 12.4-15 26-15 26Z" fill="#145c46" />
      <path d="M15.5 27.5 24 13.5l8.5 14" fill="none" stroke="#fbf9f6" strokeWidth="3.4" strokeLinecap="round" strokeLinejoin="round" />
      <path d="M20.8 22.6h6.4" stroke="#e0a447" strokeWidth="3" strokeLinecap="round" />
    </svg>
  );
}

export function Logo({ className = "" }: { className?: string }) {
  return (
    <span className={`inline-flex items-center gap-2 ${className}`}>
      <LogoMark />
      <span className="font-serif text-[22px] font-semibold leading-none tracking-[-0.01em] text-ink">
        Immo<span className="text-forest">Africa</span>
      </span>
    </span>
  );
}
