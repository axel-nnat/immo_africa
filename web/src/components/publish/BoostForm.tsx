"use client";

import Link from "next/link";
import { useRef, useState } from "react";
import { AmountList } from "@/components/AmountList";
import { PayButton } from "@/components/payments/PayButton";
import { Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { apiRequest } from "@/lib/api/client";
import type { Payment } from "@/lib/api/payments";
import { formatFcfa } from "@/lib/format";

/** Tarifs de l'API (BoostPlan). */
const PLANS = [
  { code: "three_days", days: 3, price: 500 },
  { code: "one_week", days: 7, price: 1000 },
  { code: "two_weeks", days: 15, price: 1800 },
  { code: "one_month", days: 30, price: 3000 },
] as const;

export function BoostForm({ listing }: { listing: { id: number; title: string; place: string; photo_url: string | null; city: string | null } }) {
  const [plan, setPlan] = useState<(typeof PLANS)[number]>(PLANS[1]);
  const [paid, setPaid] = useState(false);
  // Une nouvelle tentative reprend la commande déjà créée pour cette durée.
  const order = useRef<{ plan: string; id: number } | null>(null);

  async function open(): Promise<Payment> {
    if (order.current?.plan !== plan.code) {
      const created = await apiRequest<{ id: number }>(`/listings/${listing.id}/boost`, "POST", { plan: plan.code });
      order.current = { plan: plan.code, id: created.id };
    }
    return apiRequest<Payment>(`/boost-orders/${order.current.id}/pay`, "POST");
  }

  return (
    <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
      <div role="group" aria-label="Durée" className="grid gap-4 sm:grid-cols-2">
        {PLANS.map((option) => {
          const active = option === plan;
          return (
            <button
              key={option.code}
              type="button"
              aria-pressed={active}
              disabled={paid}
              onClick={() => setPlan(option)}
              className={`flex flex-col gap-1 rounded-[14px] border-2 p-5 text-left ${
                active ? "border-forest bg-forest-tint" : "border-hairline bg-surface enabled:hover:border-forest"
              }`}
            >
              <strong className="font-serif text-xl">{option.days} jours</strong>
              <span className="font-mono text-lg font-semibold">{formatFcfa(option.price)}</span>
              <span className="text-[15px] text-ink-soft">soit {formatFcfa(Math.round(option.price / option.days))} par jour</span>
            </button>
          );
        })}
      </div>
      <section aria-label="Votre commande" className="card flex flex-col gap-4 p-6">
        <div className="flex items-center gap-4">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={listing.photo_url ?? NO_PHOTO_URL} alt="" className="h-16 w-20 rounded-[10px] object-cover" />
          <div className="min-w-0">
            <strong className="block">{listing.title}</strong>
            <span className="text-[15px] text-ink-soft">{listing.place}</span>
          </div>
        </div>
        <AmountList
          lines={[
            ["Début", "dès le paiement"],
            ["Durée", `${plan.days} jours`],
          ]}
          total={["À payer", plan.price]}
        />
        {paid ? (
          <>
            <Notice tone="success">Paiement reçu. Votre annonce est en avant pendant {plan.days} jours.</Notice>
            <Link href={listing.city ? `/recherche?city=${encodeURIComponent(listing.city)}` : "/recherche"} className="btn btn-secondary">
              Voir le résultat
            </Link>
          </>
        ) : (
          <PayButton key={plan.code} label={`Payer ${formatFcfa(plan.price)}`} open={open} onPaid={() => setPaid(true)} />
        )}
      </section>
    </div>
  );
}
