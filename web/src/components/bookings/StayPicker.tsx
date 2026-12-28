"use client";

import Link from "next/link";
import { useState } from "react";
import { AmountList } from "@/components/AmountList";
import { Notice } from "@/components/primitives";
import { useSession } from "@/components/layout/SessionProvider";
import {
  addDays,
  CALENDAR_MONTHS,
  daysBetween,
  isTaken,
  MINIMUM_ADVANCE_DAYS,
  monthGrid,
  SEEKER_FEE_PERCENT,
  stayError,
  stayPrice,
  type BlockedRange,
} from "@/lib/booking";
import { formatDate, formatDateRange, formatFcfa } from "@/lib/format";

const WEEKDAYS = ["lun", "mar", "mer", "jeu", "ven", "sam", "dim"];

/** Calendrier d'un bien loué à la journée : jour d'arrivée, puis jour de départ. */
export function StayPicker({
  listingId,
  price,
  blocked,
  today,
}: {
  listingId: number;
  price: number;
  /** null si les disponibilités n'ont pas pu être lues. */
  blocked: BlockedRange[] | null;
  today: string;
}) {
  const { user } = useSession();
  const [offset, setOffset] = useState(0);
  const [start, setStart] = useState<string | null>(null);
  const [end, setEnd] = useState<string | null>(null);

  if (user && user.role !== "seeker" && user.role !== null) return null;
  if (blocked === null) return <Notice tone="error">Le calendrier ne s’affiche pas pour le moment. Rechargez la page.</Notice>;

  const [year, month] = today.split("-").map(Number);
  const shown = new Date(Date.UTC(year, month - 1 + offset, 1));
  const monthName = new Intl.DateTimeFormat("fr-FR", { month: "long", year: "numeric", timeZone: "UTC" }).format(shown);
  const firstOpen = addDays(today, MINIMUM_ADVANCE_DAYS);
  const error = start && end ? stayError(start, end, blocked, today) : null;

  function pick(day: string) {
    if (start && !end && day > start) {
      setEnd(day);
      return;
    }
    setStart(day);
    setEnd(null);
  }

  /** Un jour pris reste possible comme départ, s'il suit directement un séjour libre. */
  function disabled(day: string, taken: boolean): boolean {
    if (day < firstOpen) return true;
    if (!taken) return false;
    return !(start && !end && day > start && stayError(start, day, blocked ?? [], today) === null);
  }

  const days = start && end ? daysBetween(start, end) : 0;
  const quote = days > 0 ? stayPrice(price, days) : null;

  return (
    <div className="flex flex-col gap-4">
      <div className="flex items-center justify-between gap-2">
        <button type="button" className="btn btn-secondary px-3.5" aria-label="Mois précédent" disabled={offset === 0} onClick={() => setOffset(offset - 1)}>
          ‹
        </button>
        <strong aria-live="polite" className="first-letter:uppercase">
          {monthName}
        </strong>
        <button
          type="button"
          className="btn btn-secondary px-3.5"
          aria-label="Mois suivant"
          disabled={offset === CALENDAR_MONTHS - 1}
          onClick={() => setOffset(offset + 1)}
        >
          ›
        </button>
      </div>
      <div className="grid grid-cols-7 gap-1 text-center">
        {WEEKDAYS.map((label) => (
          <span key={label} className="py-1 text-[13px] text-ink-soft">
            {label}
          </span>
        ))}
        {monthGrid(shown.getUTCFullYear(), shown.getUTCMonth()).map((day, index) => {
          if (!day) return <span key={`vide-${index}`} />;
          const taken = isTaken(day, blocked);
          const edge = day === start || day === end;
          const inside = start !== null && end !== null && day > start && day < end;
          return (
            <button
              key={day}
              type="button"
              aria-label={`${formatDate(day)}${taken ? ", déjà pris" : ""}`}
              aria-pressed={edge || inside}
              disabled={disabled(day, taken)}
              onClick={() => pick(day)}
              className={`min-h-11 rounded-lg font-mono text-[15px] disabled:cursor-not-allowed disabled:text-ink-muted ${
                taken ? "line-through" : ""
              } ${edge ? "bg-forest font-semibold text-white" : inside ? "bg-forest-tint" : "enabled:hover:bg-sand"}`}
            >
              {Number(day.slice(8))}
            </button>
          );
        })}
      </div>
      <p className="hint">Touchez le jour d’arrivée, puis celui du départ. Les jours barrés sont pris.</p>
      <p aria-live="polite" className="font-semibold first-letter:uppercase empty:hidden">
        {start && (end ? `${formatDateRange(start, end)}, ${days} jour${days > 1 ? "s" : ""}` : `Arrivée le ${formatDate(start)}. Choisissez le départ.`)}
      </p>
      {error && <Notice tone="error">{error}</Notice>}
      {start && end && quote && !error && (
        <>
          <AmountList
            lines={[
              [`${formatFcfa(price)} × ${days} jour${days > 1 ? "s" : ""}`, quote.subtotal],
              [`Frais de service (${SEEKER_FEE_PERCENT} %)`, quote.fee],
            ]}
            total={["Total", quote.total]}
          />
          <Link href={`/annonce/${listingId}/reserver?arrivee=${start}&depart=${end}`} className="btn btn-primary">
            Réserver ces dates
          </Link>
        </>
      )}
    </div>
  );
}
