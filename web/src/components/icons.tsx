import type { SVGProps } from "react";

const baseProps = {
  viewBox: "0 0 24 24",
  fill: "none",
  stroke: "currentColor",
  strokeWidth: 1.6,
  strokeLinecap: "round" as const,
  strokeLinejoin: "round" as const,
};

export function MapPinIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2.5" /></svg>; }
export function FiltersIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><line x1="4" y1="6" x2="20" y2="6" /><line x1="4" y1="12" x2="20" y2="12" /><line x1="4" y1="18" x2="20" y2="18" /><circle cx="9" cy="6" r="1.8" fill="currentColor" stroke="none" /><circle cx="16" cy="12" r="1.8" fill="currentColor" stroke="none" /><circle cx="11" cy="18" r="1.8" fill="currentColor" stroke="none" /></svg>; }
export function CloseIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><line x1="6" y1="6" x2="18" y2="18" /><line x1="18" y1="6" x2="6" y2="18" /></svg>; }
export function ChevronDownIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><polyline points="6 9 12 15 18 9" /></svg>; }
export function ListIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><line x1="8" y1="6" x2="20" y2="6" /><line x1="8" y1="12" x2="20" y2="12" /><line x1="8" y1="18" x2="20" y2="18" /><line x1="4" y1="6" x2="4.01" y2="6" /><line x1="4" y1="12" x2="4.01" y2="12" /><line x1="4" y1="18" x2="4.01" y2="18" /></svg>; }
export function MapIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21" /><line x1="9" y1="3" x2="9" y2="18" /><line x1="15" y1="6" x2="15" y2="21" /></svg>; }
export function ShieldCheckIcon(props: SVGProps<SVGSVGElement>) { return <svg {...baseProps} {...props}><path d="M12 3 4 6v6c0 5 3.5 7.5 8 9 4.5-1.5 8-4 8-9V6l-8-3Z" /><polyline points="9 12 11 14 15 10" /></svg>; }
