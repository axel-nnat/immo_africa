"use client";

import { useState, type FormEvent } from "react";
import { AmountList } from "@/components/AmountList";
import { ConfirmAction } from "@/components/applications/ConfirmAction";
import { WriteButton } from "@/components/messages/WriteButton";
import { Badge, Notice } from "@/components/primitives";
import { apiRequest } from "@/lib/api/client";
import { privateFile, type Lease, type Termination } from "@/lib/api/leases";
import { formatDate, formatFcfa, formatPhone } from "@/lib/format";
import { useServerAction } from "@/lib/useServerAction";
import { MoveOutPhotos } from "./MoveOutPhotos";
import { PhotosPicker, photosError } from "./PhotosPicker";

const STATUS: Record<Lease["status"], { label: string; tone: string }> = {
  active: { label: "Bail en cours", tone: "bg-forest-tint text-forest-ink" },
  notice_given: { label: "Départ prévu", tone: "bg-ocre-tint text-ocre-ink" },
  terminated: { label: "Terminé", tone: "bg-sand text-sand-ink" },
  disputed: { label: "Litige", tone: "bg-terracotta-tint text-terracotta-ink" },
};

function KeyHandover({ lease }: { lease: Lease }) {
  const { busy, error, setError, run } = useServerAction();
  const [photos, setPhotos] = useState<File[]>([]);
  const [notes, setNotes] = useState("");
  const ready = lease.deposit_status === "held" && lease.first_rent_status === "held";

  if (!ready) {
    return (
      <Notice tone="warning">
        En attente du paiement{" "}
        {[lease.deposit_status !== "held" && "de la caution", lease.first_rent_status !== "held" && "du premier loyer"].filter(Boolean).join(" et ")}.
        Ne remettez pas les clés avant.
      </Notice>
    );
  }

  function submit() {
    const problem = photosError(photos);
    if (problem) return setError(problem);
    const form = new FormData();
    photos.forEach((photo) => form.append("photos[]", photo));
    if (notes.trim()) form.set("notes", notes.trim());
    void run(() => apiRequest(`/leases/${lease.id}/key-handover`, "POST", form));
  }

  return (
    <div className="flex flex-col gap-4">
      <h3 className="font-serif text-xl font-semibold">Remise des clés</h3>
      <p className="text-ink-soft">
        La caution et le premier loyer sont payés. Faites l’état des lieux d’entrée avec {lease.tenant.display_name}, puis confirmez la remise des clés.
      </p>
      <PhotosPicker label="Photos de l’état des lieux d’entrée" files={photos} onChoose={setPhotos} />
      <label className="field">
        Remarques
        <textarea
          className="control"
          rows={3}
          maxLength={5000}
          placeholder="Ex. : une rayure sur la porte de la chambre"
          value={notes}
          onChange={(event) => setNotes(event.target.value)}
        />
      </label>
      {error && <Notice tone="error">{error}</Notice>}
      <div className="flex flex-wrap">
        <ConfirmAction
          label="Confirmer la remise des clés"
          question={`Avez-vous remis les clés à ${lease.tenant.display_name} ? L’état des lieux ne pourra plus être modifié.`}
          confirmLabel="Oui, les clés sont remises"
          tone="primary"
          busy={busy}
          onConfirm={submit}
        />
      </div>
    </div>
  );
}

function DepositProposal({
  lease,
  termination,
  onDone,
}: {
  lease: Lease;
  termination: Termination;
  onDone: () => void;
}) {
  const { busy, error, setError, run } = useServerAction();
  const [photos, setPhotos] = useState<File[]>([]);
  const [amount, setAmount] = useState(String(termination.deposit_deduction_amount || ""));
  const [reason, setReason] = useState(termination.deduction_reason ?? "");
  const deduction = Number(amount.replace(/\s/g, "") || 0);
  const valid = Number.isInteger(deduction) && deduction >= 0 && deduction <= lease.deposit_amount;
  const kept = termination.move_out_photos.length;

  async function submit(event: FormEvent) {
    event.preventDefault();
    const problem =
      photos.length + kept === 0
        ? "Ajoutez au moins une photo de l’état des lieux."
        : !valid
          ? `La retenue doit être comprise entre 0 et ${formatFcfa(lease.deposit_amount)}.`
          : deduction > 0 && !reason.trim()
            ? "Indiquez le motif de la retenue."
            : photosError(photos);
    if (problem) return setError(problem);
    const form = new FormData();
    photos.forEach((photo) => form.append("uploads[]", photo));
    form.set("deduction_amount", String(deduction));
    if (deduction > 0) form.set("deduction_reason", reason.trim());
    if (await run(() => apiRequest(`/lease-terminations/${termination.id}/move-out-inspection`, "POST", form))) onDone();
  }

  return (
    <form onSubmit={submit} noValidate className="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(240px,1fr)]">
      <div className="flex min-w-0 flex-col gap-4">
        <PhotosPicker label="Photos de l’état des lieux de sortie" files={photos} kept={kept} onChoose={setPhotos} />
        <div className="grid gap-4 sm:grid-cols-2">
          <label className="field">
            Retenue sur la caution (FCFA)
            <input className="control font-mono" inputMode="numeric" placeholder="0" value={amount} onChange={(event) => setAmount(event.target.value)} />
          </label>
          <label className="field">
            Motif de la retenue
            <input
              className="control"
              maxLength={2000}
              placeholder="Ex. : peinture à refaire"
              value={reason}
              onChange={(event) => setReason(event.target.value)}
            />
          </label>
        </div>
        {error && <Notice tone="error">{error}</Notice>}
        <button type="submit" className="btn btn-primary self-start" disabled={busy}>
          Proposer ce montant
        </button>
      </div>
      <div className="flex flex-col gap-3">
        <h4 className="font-serif text-lg font-semibold">Caution</h4>
        <AmountList
          lines={[
            ["Caution bloquée", lease.deposit_amount],
            ["Retenue proposée", valid ? `− ${formatFcfa(deduction)}` : "À corriger"],
          ]}
          total={valid ? [`À rendre à ${lease.tenant.display_name}`, lease.deposit_amount - deduction] : undefined}
        />
        <p className="hint">La retenue ne peut pas dépasser la caution.</p>
      </div>
    </form>
  );
}

function Departure({ lease, termination }: { lease: Lease; termination: Termination }) {
  const { busy, error, run } = useServerAction();
  const [editing, setEditing] = useState(false);
  const name = lease.tenant.display_name;
  const status = termination.deposit_return_status;
  const showForm = !termination.move_out_inspected_at || editing;

  return (
    <div className="flex flex-col gap-4">
      <h3 className="font-serif text-xl font-semibold">Départ</h3>
      <p>
        {termination.initiated_by === "tenant" ? `${name} a donné son préavis.` : "Vous avez donné votre préavis."} Fin du bail le{" "}
        {formatDate(termination.effective_date)}.
        {showForm && " Faites l’état des lieux de sortie, puis rendez la caution."}
      </p>
      {showForm ? (
        <DepositProposal lease={lease} termination={termination} onDone={() => setEditing(false)} />
      ) : (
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
            total={[`À rendre à ${name}`, lease.deposit_amount - termination.deposit_deduction_amount]}
          />
          {status === "pending" && (
            <>
              <Notice tone="success">
                {termination.deposit_deduction_amount > 0
                  ? `Proposition envoyée à ${name}. La caution est rendue dès son accord.`
                  : "État des lieux enregistré, sans retenue. Vous pouvez rendre la caution."}
              </Notice>
              {termination.deposit_deduction_amount > 0 && (
                <p className="text-ink-soft">En cas de désaccord, la caution reste bloquée jusqu’à la médiation.</p>
              )}
              <div className="flex flex-wrap gap-3">
                {termination.deposit_deduction_amount === 0 && (
                  <ConfirmAction
                    label="Rendre la caution"
                    question={`Rendre ${formatFcfa(lease.deposit_amount)} à ${name} et clôturer le bail ?`}
                    confirmLabel="Oui, rendre la caution"
                    tone="primary"
                    busy={busy}
                    onConfirm={() => void run(() => apiRequest(`/lease-terminations/${termination.id}/return-deposit`, "POST"))}
                  />
                )}
                <button type="button" className="btn btn-secondary" onClick={() => setEditing(true)}>
                  Modifier
                </button>
              </div>
            </>
          )}
          {status === "disputed" && (
            <Notice tone="warning">{name} conteste la retenue. Vous ne pouvez pas clôturer le dossier avant la fin de la médiation.</Notice>
          )}
          {status === "returned" && <Notice tone="success">Caution réglée. Le bail est clôturé.</Notice>}
          {error && <Notice tone="error">{error}</Notice>}
        </>
      )}
    </div>
  );
}

function GiveNotice({ lease }: { lease: Lease }) {
  const { busy, error, run } = useServerAction();
  return (
    <>
      <ConfirmAction
        label="Donner congé"
        question={`Mettre fin à ce bail ? Votre préavis est de ${lease.landlord_notice_days} jours et commence aujourd’hui.`}
        confirmLabel="Oui, donner congé"
        tone="danger"
        busy={busy}
        onConfirm={() => void run(() => apiRequest(`/leases/${lease.id}/termination`, "POST"))}
      />
      {error && <Notice tone="error">{error}</Notice>}
    </>
  );
}

export function LandlordLease({ lease }: { lease: Lease }) {
  const { listing, tenant, termination } = lease;
  const status = STATUS[lease.status];
  const title = [listing?.title, listing?.neighborhood].filter(Boolean).join(", ");

  return (
    <li>
      <section aria-label={title} className="card flex flex-col gap-5 p-6">
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 className="title-section">{title}</h2>
            <p className="text-ink-soft">
              {tenant.display_name}
              {tenant.phone && ` · ${formatPhone(tenant.phone)}`} · du {formatDate(lease.starts_at)} au {formatDate(lease.ends_at)}
            </p>
          </div>
          <Badge tone={status.tone}>{status.label}</Badge>
        </div>
        {!lease.keys_handed_over_at && !termination && <KeyHandover lease={lease} />}
        {termination && <Departure lease={lease} termination={termination} />}
        <div className="flex flex-wrap items-center gap-x-5 gap-y-3">
          {listing && <WriteButton listingId={listing.id} recipientId={tenant.id} label={`Écrire à ${tenant.display_name}`} />}
          <a href={privateFile(`/leases/${lease.id}/pdf`)} download className="link">
            Contrat de bail (PDF)
          </a>
          {lease.has_move_in_report && (
            <a href={privateFile(`/leases/${lease.id}/move-in-report`)} download className="link">
              État des lieux d’entrée (PDF)
            </a>
          )}
          {!termination && lease.keys_handed_over_at && <GiveNotice lease={lease} />}
        </div>
      </section>
    </li>
  );
}
