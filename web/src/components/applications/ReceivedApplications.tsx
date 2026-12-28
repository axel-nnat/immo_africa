"use client";

import Link from "next/link";
import { useState } from "react";
import { WriteButton } from "@/components/messages/WriteButton";
import { Badge, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { mapOwnerApplication, type ApplicationStatus, type OwnerApplication } from "@/lib/api/applications";
import { apiRequest } from "@/lib/api/client";
import { formatDate, formatFcfa, withDe } from "@/lib/format";
import { ConfirmAction } from "./ConfirmAction";

const STATES: Partial<Record<ApplicationStatus, { label: string; tone: string }>> = {
  forwarded_to_owner: { label: "À examiner", tone: "bg-ocre-tint text-ocre-ink" },
  accepted: { label: "Accepté", tone: "bg-forest-tint text-forest-ink" },
  rejected: { label: "Refusé", tone: "bg-terracotta-tint text-terracotta-ink" },
  lease_signed: { label: "Bail signé", tone: "bg-forest-tint text-forest-ink" },
};

function Received({ initial }: { initial: OwnerApplication }) {
  const [application, setApplication] = useState(initial);
  const [note, setNote] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { listing, seeker, status } = application;
  const state = STATES[status];
  const deposit =
    listing?.price && application.security_deposit_months ? listing.price * application.security_deposit_months : null;

  async function decide(decision: "accepted" | "rejected") {
    setBusy(true);
    setError(null);
    try {
      const updated = await apiRequest<OwnerApplication>(`/applications/${application.id}/decision`, "POST", {
        decision,
        note: note.trim() || null,
      });
      setApplication(mapOwnerApplication(updated));
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Votre réponse n’a pas été enregistrée. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  const facts = [
    application.documents_complete ? "Pièce d’identité et justificatif de revenus fournis" : "Pièces incomplètes",
    seeker.identity_verified ? "Identité confirmée par ImmoAfrica" : "Identité pas encore vérifiée",
    application.guarantor_provided ? "Garant indiqué" : "Pas de garant",
    application.is_diaspora ? "Vit à l’étranger" : "Vit au Cameroun",
    `Score de fiabilité : ${application.seeker_reliability_score} points`,
  ];

  return (
    <li className="grid items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
      <section aria-label={`Dossier ${withDe(seeker.display_name)}`} className="card flex min-w-0 flex-col gap-4 p-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h2 className="title-section">Dossier {withDe(seeker.display_name)}</h2>
          {state && <Badge tone={state.tone}>{state.label}</Badge>}
        </div>
        <p>
          {application.desired_start_date && `Entrée souhaitée le ${formatDate(application.desired_start_date)}, `}
          {application.desired_start_date ? "bail" : "Bail"} de {application.lease_duration_months} mois.
          {application.submitted_at && ` Dossier reçu le ${formatDate(application.submitted_at)}.`}
        </p>
        <ul className="list-disc space-y-1 pl-5 text-ink-soft">
          {facts.map((fact) => (
            <li key={fact}>{fact}</li>
          ))}
        </ul>

        {status === "forwarded_to_owner" && (
          <>
            <label className="field">
              Message au candidat (facultatif)
              <textarea
                className="control"
                rows={3}
                maxLength={2000}
                placeholder="Une précision sur votre réponse"
                value={note}
                onChange={(event) => setNote(event.target.value)}
              />
            </label>
            <div className="flex flex-wrap gap-3">
              <ConfirmAction
                label="Accepter le dossier"
                question={`Accepter le dossier ${withDe(seeker.display_name)} ? Vos numéros de téléphone deviendront visibles l’un pour l’autre. Cette réponse est définitive.`}
                confirmLabel="Oui, accepter"
                tone="primary"
                busy={busy}
                onConfirm={() => void decide("accepted")}
              />
              <ConfirmAction
                label="Refuser"
                question={`Refuser le dossier ${withDe(seeker.display_name)} ? Cette réponse est définitive.`}
                confirmLabel="Oui, refuser"
                tone="danger"
                busy={busy}
                onConfirm={() => void decide("rejected")}
              />
            </div>
          </>
        )}
        {status === "accepted" && (
          <Notice tone="success">Dossier accepté. Vos numéros sont maintenant visibles. Le candidat peut signer le bail depuis son espace.</Notice>
        )}
        {status === "lease_signed" && (
          <Notice tone="success">
            Bail signé.{" "}
            <Link href="/locations" className="underline underline-offset-4">
              Suivre la location
            </Link>
          </Notice>
        )}
        {status === "rejected" && <Notice tone="neutral">Dossier refusé. Votre réponse s’affiche chez le candidat.</Notice>}
        {status !== "forwarded_to_owner" && application.decision_note && (
          <p className="text-ink-soft">Votre message : « {application.decision_note} »</p>
        )}
        {error && <Notice tone="error">{error}</Notice>}
        {listing && status !== "rejected" && (
          <div className="flex flex-wrap gap-3">
            <WriteButton listingId={listing.id} recipientId={seeker.id} label={`Écrire à ${seeker.display_name}`} />
          </div>
        )}
      </section>

      {listing && (
        <section aria-label="Le bien concerné" className="card flex flex-col gap-3 overflow-hidden">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={listing.photo_url ?? NO_PHOTO_URL} alt="" className="h-[150px] w-full object-cover" />
          <div className="flex flex-col gap-3 px-6 pb-6">
            <div>
              <strong className="block font-serif text-lg leading-tight">{listing.title}</strong>
              <span className="text-[15px] text-ink-soft">{[listing.neighborhood, listing.city].filter(Boolean).join(", ")}</span>
            </div>
            <dl className="flex flex-col gap-2 text-[15px]">
              {(
                [
                  ["Loyer", listing.price],
                  ["Charges", listing.charges],
                  ["Caution proposée", deposit],
                ] as const
              )
                .filter(([, amount]) => amount)
                .map(([label, amount]) => (
                  <div key={label} className="flex justify-between gap-3">
                    <dt className="text-ink-soft">{label}</dt>
                    <dd className="font-mono font-semibold">{formatFcfa(amount)}</dd>
                  </div>
                ))}
            </dl>
          </div>
        </section>
      )}
    </li>
  );
}

export function ReceivedApplications({ applications }: { applications: OwnerApplication[] }) {
  if (applications.length === 0) {
    return (
      <div className="card flex flex-col gap-3 p-6">
        <h2 className="title-section">Aucun dossier pour le moment</h2>
        <p className="text-ink-soft">Les dossiers déposés sur vos annonces louées au mois apparaîtront ici.</p>
      </div>
    );
  }
  return (
    <ul className="flex flex-col gap-8">
      {applications.map((application) => (
        <Received key={application.id} initial={application} />
      ))}
    </ul>
  );
}
