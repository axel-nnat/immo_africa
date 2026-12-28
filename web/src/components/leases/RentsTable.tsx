"use client";

import { Badge, Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { currentRent, rentSituation, rentTotal, type Lease, type RentPayment } from "@/lib/api/leases";
import { addDays } from "@/lib/booking";
import { formatDate, formatFcfa, formatMonth } from "@/lib/format";
import { useServerAction } from "@/lib/useServerAction";

/** L'échéance à suivre : le premier loyer non soldé dû ce mois-ci ou avant, sinon le dernier payé. */
function followed(lease: Lease, today: string): RentPayment | null {
  const next = currentRent(lease);
  const lastPaid = lease.rent_payments.filter((rent) => rent.status === "paid").at(-1) ?? null;
  if (!next) return lastPaid;
  return next.due_date.slice(0, 7) <= today.slice(0, 7) || !lastPaid ? next : lastPaid;
}

/** Même règle que l'API : trois jours avant l'échéance au plus tôt, une fois par jour. */
function canRemind(rent: RentPayment, today: string): boolean {
  return rent.status !== "paid" && rent.due_date <= addDays(today, 3) && rent.reminder_sent_at?.slice(0, 10) !== today;
}

function RemindButton({ rent, name }: { rent: RentPayment; name: string }) {
  const { busy, error, run } = useServerAction();
  return (
    <>
      <button
        type="button"
        className="btn btn-secondary"
        disabled={busy}
        onClick={() => void run(() => apiRequest(`/rent-payments/${rent.id}/remind`, "POST"))}
      >
        Envoyer un rappel à {name}
      </button>
      {error && <Notice tone="error">{error}</Notice>}
    </>
  );
}

export function RentsTable({ leases, today }: { leases: Lease[]; today: string }) {
  const rows = leases
    .filter((lease) => lease.status !== "terminated")
    .map((lease) => ({ lease, rent: followed(lease, today) }))
    .filter((row): row is { lease: Lease; rent: RentPayment } => row.rent !== null);
  if (rows.length === 0) return null;
  const toRemind = rows.filter(({ rent }) => canRemind(rent, today));
  const reminded = rows.filter(({ rent }) => rent.status !== "paid" && rent.reminder_sent_at?.slice(0, 10) === today);

  return (
    <section className="card flex flex-col gap-4 p-6">
      <h2 className="title-section">Loyers</h2>
      <div className="overflow-x-auto">
        <table className="data-table">
          <thead>
            <tr>
              <th scope="col">Bien</th>
              <th scope="col">Locataire</th>
              <th scope="col">Échéance</th>
              <th scope="col">Loyer et charges</th>
              <th scope="col">Situation</th>
            </tr>
          </thead>
          <tbody>
            {rows.map(({ lease, rent }) => {
              const situation = rentSituation(rent, today);
              return (
                <tr key={lease.id}>
                  <th scope="row">{[lease.listing?.title, lease.listing?.neighborhood].filter(Boolean).join(", ")}</th>
                  <td>{lease.tenant.display_name}</td>
                  <td>
                    <span className="block first-letter:uppercase">{formatMonth(rent.due_date, true)}</span>
                    <span className="text-[13px] text-ink-soft">avant le {formatDate(rent.due_date)}</span>
                  </td>
                  <td className="font-mono">{formatFcfa(rentTotal(rent))}</td>
                  <td>
                    <Badge tone={situation.tone}>{situation.label}</Badge>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>
      {reminded.length > 0 && (
        <Notice tone="success">Rappel enregistré aujourd’hui pour {reminded.map(({ lease }) => lease.tenant.display_name).join(", ")}.</Notice>
      )}
      {toRemind.length > 0 && (
        <div className="flex flex-wrap gap-3">
          {toRemind.map(({ lease, rent }) => (
            <RemindButton key={rent.id} rent={rent} name={lease.tenant.display_name} />
          ))}
        </div>
      )}
    </section>
  );
}
