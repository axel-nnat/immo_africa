"use client";

import { AmountList } from "@/components/AmountList";
import { ConfirmAction } from "@/components/applications/ConfirmAction";
import { WriteButton } from "@/components/messages/WriteButton";
import { PayButton } from "@/components/payments/PayButton";
import { Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { currentRent, privateFile, rentTotal, type Lease } from "@/lib/api/leases";
import type { Payment } from "@/lib/api/payments";
import { formatDate, formatFcfa, formatMonth, formatPhone } from "@/lib/format";
import { useServerAction } from "@/lib/useServerAction";
import { MoveOutPhotos } from "./MoveOutPhotos";
import { RentCard } from "./RentCard";

const DEPOSIT_TEXT: Record<Lease["deposit_status"], string> = {
  pending: "À payer avant la remise des clés.",
  held: "Elle reste bloquée jusqu’à la fin du bail. Ni le propriétaire ni ImmoAfrica ne peut l’utiliser pendant le bail.",
  returned: "La caution est réglée, le bail est clôturé.",
};

function Leaving({ lease }: { lease: Lease }) {
  const { busy, error, run } = useServerAction();
  const { termination } = lease;
  const waiting = termination?.deposit_return_status === "pending";

  return (
    <section className="card flex flex-col gap-4 p-6">
      <h2 className="title-section">Quitter le logement</h2>
      {!termination && !lease.keys_handed_over_at && (
        <p className="text-ink-soft">Vous pourrez donner votre préavis après la remise des clés.</p>
      )}
      {!termination && lease.keys_handed_over_at && (
        <>
          <p className="text-ink-soft">Votre préavis est de {lease.tenant_notice_days} jours. Il commence le jour de votre demande.</p>
          <ConfirmAction
            label="Donner mon préavis"
            question="Confirmez-vous votre départ ? Le propriétaire le verra aussitôt dans son espace."
            confirmLabel="Oui, donner mon préavis"
            tone="danger"
            busy={busy}
            onConfirm={() => void run(() => apiRequest(`/leases/${lease.id}/termination`, "POST"))}
          />
        </>
      )}
      {termination && (
        <Notice tone="neutral">
          {termination.initiated_by === "tenant" ? "Préavis envoyé." : "Le propriétaire a donné son préavis."} Fin du bail le{" "}
          {formatDate(termination.effective_date)}.
        </Notice>
      )}
      {termination && !termination.move_out_inspected_at && (
        <p className="text-ink-soft">Suite : état des lieux de sortie avec photos, puis retour de la caution.</p>
      )}
      {termination?.move_out_inspected_at && (
        <>
          <MoveOutPhotos photos={termination.move_out_photos} />
          <AmountList
            lines={[
              ["Caution", lease.deposit_amount],
              [
                termination.deduction_reason ? `Retenue : ${termination.deduction_reason}` : "Retenue",
                `− ${formatFcfa(termination.deposit_deduction_amount)}`,
              ],
            ]}
            total={["Vous recevez", lease.deposit_amount - termination.deposit_deduction_amount]}
          />
          {waiting && (
            <div className="flex flex-wrap gap-3">
              <ConfirmAction
                label="Accepter"
                question={`Accepter de recevoir ${formatFcfa(lease.deposit_amount - termination.deposit_deduction_amount)} ? Votre accord est définitif.`}
                confirmLabel="Oui, accepter"
                tone="primary"
                busy={busy}
                onConfirm={() =>
                  void run(() =>
                    apiRequest(`/lease-terminations/${termination.id}/accept`, "POST", {
                      deduction_amount: termination.deposit_deduction_amount,
                    }),
                  )
                }
              />
              {termination.deposit_deduction_amount > 0 && (
                <ConfirmAction
                  label="Contester la retenue"
                  question="Ouvrir un litige ? La caution reste bloquée jusqu’à la médiation."
                  confirmLabel="Oui, contester"
                  tone="danger"
                  busy={busy}
                  onConfirm={() => void run(() => apiRequest(`/lease-terminations/${termination.id}/dispute`, "POST"))}
                />
              )}
            </div>
          )}
          {termination.deposit_return_status === "returned" && <Notice tone="success">Accord enregistré. Le dossier est clôturé.</Notice>}
          {termination.deposit_return_status === "disputed" && (
            <Notice tone="warning">Litige ouvert. La caution reste bloquée jusqu’à la médiation.</Notice>
          )}
        </>
      )}
      {error && <Notice tone="error">{error}</Notice>}
    </section>
  );
}

export function TenantLease({ lease, today }: { lease: Lease; today: string }) {
  const { refresh } = useServerAction();
  const { listing } = lease;
  const rent = lease.status === "terminated" ? null : currentRent(lease);
  const paid = lease.rent_payments.filter((payment) => payment.status === "paid").reverse();

  return (
    <article className="flex flex-col gap-6">
      <p className="text-ink-soft">
        {[listing?.title, listing?.neighborhood].filter(Boolean).join(", ")}. Bail du {formatDate(lease.starts_at)} au {formatDate(lease.ends_at)}.
      </p>
      <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
        <div className="flex min-w-0 flex-col gap-6">
          {!lease.keys_handed_over_at && (
            <Notice tone={lease.deposit_status === "held" && lease.first_rent_status === "held" ? "success" : "warning"}>
              {lease.deposit_status === "held" && lease.first_rent_status === "held"
                ? "Tout est payé. Convenez avec le propriétaire du jour de la remise des clés."
                : "Bail signé. Payez la caution et le premier loyer pour recevoir les clés."}
            </Notice>
          )}
          {rent && <RentCard lease={lease} rent={rent} today={today} onPaid={refresh} />}
          <section className="card flex flex-col gap-4 p-6">
            <h2 className="title-section">Loyers payés</h2>
            {paid.length === 0 ? (
              <p className="text-ink-soft">Aucun loyer payé pour le moment.</p>
            ) : (
              <div className="overflow-x-auto">
                <table className="data-table">
                  <thead>
                    <tr>
                      <th scope="col">Mois</th>
                      <th scope="col">Montant</th>
                      <th scope="col">Payé le</th>
                      <th scope="col">Quittance</th>
                    </tr>
                  </thead>
                  <tbody>
                    {paid.map((payment) => (
                      <tr key={payment.id}>
                        <th scope="row" className="first-letter:uppercase">
                          {formatMonth(payment.due_date, true)}
                        </th>
                        <td className="font-mono">{formatFcfa(rentTotal(payment))}</td>
                        <td>{payment.paid_at && formatDate(payment.paid_at)}</td>
                        <td>
                          <a href={privateFile(`/rent-payments/${payment.id}/quittance`)} download className="link">
                            Télécharger
                          </a>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </section>
        </div>
        <div className="flex min-w-0 flex-col gap-6">
          <section className="card flex flex-col gap-3 p-6">
            <h2 className="title-section">Ma caution</h2>
            <span className="font-mono text-2xl font-semibold">{formatFcfa(lease.deposit_amount)}</span>
            <p className="text-ink-soft">{DEPOSIT_TEXT[lease.deposit_status]}</p>
            {lease.deposit_status === "pending" &&
              (lease.payments_open ? (
                <PayButton
                  label="Payer la caution"
                  open={() => apiRequest<Payment>(`/leases/${lease.id}/deposit-payment`, "POST")}
                  onPaid={refresh}
                />
              ) : (
                <Notice tone="warning">Le paiement en ligne n’est pas encore ouvert.</Notice>
              ))}
          </section>
          <section className="card flex flex-col items-start gap-2 p-6">
            <h2 className="title-section">Documents</h2>
            <a href={privateFile(`/leases/${lease.id}/pdf`)} download className="link inline-flex min-h-11 items-center">
              Contrat de bail (PDF)
            </a>
            {lease.has_move_in_report && (
              <a href={privateFile(`/leases/${lease.id}/move-in-report`)} download className="link inline-flex min-h-11 items-center">
                État des lieux d’entrée (PDF)
              </a>
            )}
          </section>
          <section className="card flex flex-col items-start gap-3 p-6">
            <h2 className="title-section">Propriétaire</h2>
            <p>
              {lease.landlord.display_name}
              {lease.landlord.phone && (
                <>
                  <br />
                  <a href={`tel:${lease.landlord.phone}`} className="link font-mono">
                    {formatPhone(lease.landlord.phone)}
                  </a>
                </>
              )}
            </p>
            {listing && <WriteButton listingId={listing.id} recipientId={lease.landlord.id} label="Écrire au propriétaire" />}
          </section>
          <Leaving lease={lease} />
        </div>
      </div>
    </article>
  );
}
