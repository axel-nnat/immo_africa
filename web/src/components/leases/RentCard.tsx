"use client";

import { useState } from "react";
import { PayButton } from "@/components/payments/PayButton";
import { ChoiceChip, Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { penaltyOf, previewInstallments, rentTotal, type Lease, type RentPayment } from "@/lib/api/leases";
import type { Payment } from "@/lib/api/payments";
import { formatDate, formatFcfa, formatMonth, withDe } from "@/lib/format";

interface Row {
  key: number;
  due_on: string;
  amount: number;
  penalty: number;
  paid: boolean;
}

/** Loyer du mois, en une à trois fois tant que rien n'est encore versé. */
export function RentCard({ lease, rent, today, onPaid }: { lease: Lease; rent: RentPayment; today: string; onPaid: () => void }) {
  const [count, setCount] = useState(1);
  const { late_rules: rules } = lease;
  const total = rentTotal(rent);
  const started = rent.plan?.installments.some((installment) => installment.status === "paid") ?? false;

  const rows: Row[] = started
    ? (rent.plan?.installments ?? []).map((installment) => ({
        key: installment.sequence,
        due_on: installment.due_on,
        amount: installment.amount,
        penalty: installment.penalty_amount,
        paid: installment.status === "paid",
      }))
    : previewInstallments(total, count, rent.due_date > today ? rent.due_date : today).map((row, index) => ({
        key: index + 1,
        ...row,
        penalty: 0,
        paid: false,
      }));
  const paidCount = rows.filter((row) => row.paid).length;
  const next = rows.find((row) => !row.paid);
  if (!next) return null;
  const highestPenalty = penaltyOf(Math.max(...rows.map((row) => row.amount)), rules.late_penalty_percent);
  const plannedCount = started ? (rent.plan?.installments_count ?? 1) : count;

  return (
    <section className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-baseline justify-between gap-3">
        <h2 className="title-section">Loyer {withDe(formatMonth(rent.due_date))}</h2>
        <span className="font-mono text-xl font-semibold">{formatFcfa(total)}</span>
      </div>
      <p className="text-ink-soft">
        Loyer {formatFcfa(rent.rent_amount)}
        {rent.charges_amount ? ` et charges ${formatFcfa(rent.charges_amount)}` : ""}, à payer avant le {formatDate(rent.due_date)}.
      </p>
      {started ? (
        <Notice tone="success">
          {paidCount} versement{paidCount > 1 ? "s reçus" : " reçu"} sur {rows.length}. Prochain versement avant le {formatDate(next.due_on)}.
        </Notice>
      ) : (
        <div className="flex flex-col gap-2">
          <strong className="text-[15px]">Payer en</strong>
          <div role="group" aria-label="Payer en" className="flex flex-wrap gap-2">
            {Array.from({ length: lease.max_installments }, (_, index) => index + 1).map((value) => (
              <ChoiceChip key={value} active={count === value} onClick={() => setCount(value)}>
                {value} fois
              </ChoiceChip>
            ))}
          </div>
        </div>
      )}
      <div className="overflow-x-auto">
        <table className="data-table">
          <thead>
            <tr>
              <th scope="col">Versement</th>
              <th scope="col">À payer avant le</th>
              <th scope="col">Montant</th>
              {started && <th scope="col">Situation</th>}
            </tr>
          </thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.key}>
                <th scope="row">{row.key}</th>
                <td>{formatDate(row.due_on)}</td>
                <td className="font-mono">
                  {formatFcfa(row.amount)}
                  {row.penalty > 0 && <span className="block text-[13px] text-terracotta-ink">+ {formatFcfa(row.penalty)} de pénalité</span>}
                </td>
                {started && <td>{row.paid ? "Payé" : "À payer"}</td>}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {rules.late_penalty_percent > 0 && (
        <p className="hint">
          Après la date prévue, vous avez {rules.grace_days} jours de délai. Ensuite, une pénalité unique de {rules.late_penalty_percent} % du
          versement en retard s’applique, soit {formatFcfa(highestPenalty)} au maximum par versement.
        </p>
      )}
      {!started && count > 1 && rent.month_number === 1 && (
        <Notice tone="neutral">Les clés sont remises une fois la caution et le premier loyer payés en entier.</Notice>
      )}
      {lease.payments_open ? (
        <PayButton
          // Un autre choix d'échéancier ouvre un autre paiement.
          key={`${rent.id}-${next.key}-${plannedCount}`}
          label={`Payer ${formatFcfa(next.amount + next.penalty)}`}
          open={() => apiRequest<Payment>(`/rent-payments/${rent.id}/pay`, "POST", { installments: plannedCount })}
          onPaid={onPaid}
        />
      ) : (
        <Notice tone="warning">Le paiement en ligne n’est pas encore ouvert.</Notice>
      )}
    </section>
  );
}
