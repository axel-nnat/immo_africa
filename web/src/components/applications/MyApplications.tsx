"use client";

import Link from "next/link";
import { useState } from "react";
import { AmountList } from "@/components/AmountList";
import { WriteButton } from "@/components/messages/WriteButton";
import { Badge, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import {
  canWithdraw,
  mapSeekerApplication,
  PROGRESS_STEPS,
  progressOf,
  type ApplicationStatus,
  type SeekerApplication,
} from "@/lib/api/applications";
import { apiRequest } from "@/lib/api/client";
import { formatDate } from "@/lib/format";
import { ConfirmAction } from "./ConfirmAction";

const STATES: Record<ApplicationStatus, { label: string; tone: string }> = {
  draft: { label: "Pas encore envoyé", tone: "bg-sand text-sand-ink" },
  submitted: { label: "En cours", tone: "bg-ocre-tint text-ocre-ink" },
  under_review: { label: "En cours", tone: "bg-ocre-tint text-ocre-ink" },
  forwarded_to_owner: { label: "En cours", tone: "bg-ocre-tint text-ocre-ink" },
  accepted: { label: "Accepté", tone: "bg-forest-tint text-forest-ink" },
  lease_signed: { label: "Bail signé", tone: "bg-forest-tint text-forest-ink" },
  rejected: { label: "Refusé", tone: "bg-terracotta-tint text-terracotta-ink" },
  withdrawn: { label: "Retiré", tone: "bg-sand text-sand-ink" },
};

const EXPLANATIONS: Partial<Record<ApplicationStatus, string>> = {
  draft: "Ce dossier est enregistré, mais le propriétaire ne l’a pas reçu.",
  submitted: "Votre dossier est en cours de vérification.",
  under_review: "Votre dossier est en cours de vérification.",
  forwarded_to_owner: "Le propriétaire examine votre dossier. Sa réponse s’affichera ici.",
  accepted: "Le propriétaire a accepté votre dossier. Vos numéros sont maintenant visibles. Relisez les conditions, puis signez le bail.",
  lease_signed: "Votre bail est signé. Payez la caution et le premier loyer pour recevoir les clés.",
  withdrawn: "Vous avez retiré ce dossier. Vous pouvez en déposer un nouveau depuis l’annonce.",
};

function ApplicationCard({ initial }: { initial: SeekerApplication }) {
  const [application, setApplication] = useState(initial);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const { status, listing } = application;
  const reached = progressOf(status);
  const place = [listing?.neighborhood, listing?.city].filter(Boolean).join(", ");

  async function sign() {
    setBusy(true);
    setError(null);
    try {
      await apiRequest(`/applications/${application.id}/lease`, "POST");
      setApplication({ ...application, status: "lease_signed" });
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Le bail n’a pas été signé. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  async function act(action: "submit" | "withdraw") {
    setBusy(true);
    setError(null);
    try {
      setApplication(mapSeekerApplication(await apiRequest<SeekerApplication>(`/applications/${application.id}/${action}`, "POST")));
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’action a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <li className="card flex flex-col gap-4 p-6">
      <div className="flex flex-wrap items-center gap-4">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={listing?.photo_url ?? NO_PHOTO_URL} alt="" className="h-[90px] w-[120px] rounded-[10px] object-cover" />
        <div className="flex min-w-0 flex-[1_1_220px] flex-col gap-1">
          <h2 className="font-serif text-xl font-semibold leading-tight">
            {listing?.status === "published" ? (
              <Link href={`/annonce/${listing.id}`} className="hover:text-forest hover:underline">
                {listing.title}
              </Link>
            ) : (
              (listing?.title ?? "Annonce supprimée")
            )}
          </h2>
          <span className="text-ink-soft">
            {[place, application.submitted_at && `déposé le ${formatDate(application.submitted_at)}`].filter(Boolean).join(" · ")}
          </span>
        </div>
        <Badge tone={STATES[status].tone}>{STATES[status].label}</Badge>
      </div>

      {reached > 0 && (
        <ol aria-label="Avancement" className="grid gap-2 sm:grid-cols-4">
          {PROGRESS_STEPS.map((label, index) => (
            <li
              key={label}
              aria-current={index + 1 === reached ? "step" : undefined}
              className={`border-t-4 pt-2 text-[15px] ${
                index < reached ? "border-forest font-semibold" : "border-hairline text-ink-soft"
              }`}
            >
              {label}
            </li>
          ))}
        </ol>
      )}

      {EXPLANATIONS[status] && <p className="text-ink-soft">{EXPLANATIONS[status]}</p>}
      {application.decision_note && (
        <Notice tone="neutral">Message du propriétaire : « {application.decision_note} »</Notice>
      )}
      {status === "accepted" && listing?.price != null && (
        <div className="max-w-md rounded-xl bg-sand p-5">
          <AmountList
            lines={[
              ...(application.desired_start_date ? ([["Début du bail", formatDate(application.desired_start_date)]] as const) : []),
              ["Durée", `${application.lease_duration_months} mois`],
              ["Loyer mensuel", listing.price],
              ["Charges mensuelles", listing.charges ?? 0],
              ["Caution", listing.price * (application.security_deposit_months ?? 1)],
            ]}
          />
        </div>
      )}
      {error && <Notice tone="error">{error}</Notice>}

      <div className="flex flex-wrap gap-3 empty:hidden">
        {status === "draft" && (
          <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void act("submit")}>
            Envoyer mon dossier
          </button>
        )}
        {status === "accepted" && (
          <ConfirmAction
            label="Signer le bail"
            question="Signer ce bail aux conditions affichées ? Votre signature vous engage."
            confirmLabel="Oui, je signe"
            tone="primary"
            busy={busy}
            onConfirm={() => void sign()}
          />
        )}
        {status === "lease_signed" && (
          <Link href="/mon-bail" className="btn btn-primary">
            Voir mon bail
          </Link>
        )}
        {listing && reached > 0 && (
          <WriteButton listingId={listing.id} recipientId={listing.owner_id} label="Écrire au propriétaire" />
        )}
        {status === "rejected" && (
          <Link
            href={listing?.city ? `/recherche?city=${encodeURIComponent(listing.city)}` : "/recherche"}
            className="btn btn-secondary"
          >
            Voir d’autres biens
          </Link>
        )}
        {canWithdraw(status) && (
          <ConfirmAction
            label="Retirer mon dossier"
            question="Retirer ce dossier ? Le propriétaire n’y aura plus accès."
            confirmLabel="Oui, retirer"
            tone="danger"
            busy={busy}
            onConfirm={() => void act("withdraw")}
          />
        )}
      </div>
    </li>
  );
}

export function MyApplications({ applications }: { applications: SeekerApplication[] }) {
  if (applications.length === 0) {
    return (
      <div className="card flex flex-col items-start gap-3 p-6">
        <h2 className="title-section">Vous n’avez pas encore déposé de dossier</h2>
        <p className="text-ink-soft">Ouvrez une annonce qui vous plaît, puis touchez « Déposer mon dossier ».</p>
        <Link href="/recherche" className="btn btn-primary">
          Chercher un bien
        </Link>
      </div>
    );
  }
  return (
    <ul className="flex flex-col gap-5">
      {applications.map((application) => (
        <ApplicationCard key={application.id} initial={application} />
      ))}
    </ul>
  );
}
