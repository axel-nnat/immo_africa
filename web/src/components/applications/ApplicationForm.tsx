"use client";

import Link from "next/link";
import { useRef, useState } from "react";
import { DocumentPicker } from "@/components/DocumentPicker";
import { WriteButton } from "@/components/messages/WriteButton";
import { ChoiceChip, Notice } from "@/components/primitives";
import { StepList } from "@/components/StepList";
import type { SeekerApplication } from "@/lib/api/applications";
import { apiRequest } from "@/lib/api/client";
import {
  documentError,
  documentLabels,
  INITIAL_FIELDS,
  localDate,
  stepError,
  toFormData,
  type ApplicationFields,
} from "@/lib/applicationForm";
import { formatDate, formatFcfa } from "@/lib/format";

const STEPS = ["Projet", "Pièces", "Garant", "Envoi"];

interface Props {
  listing: { id: number; title: string; owner_id: number | null; price: number | null };
}

export function ApplicationForm({ listing }: Props) {
  const [step, setStep] = useState(1);
  const [fields, setFields] = useState(INITIAL_FIELDS);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  // Le dossier créé n'est pas renvoyé en entier si seule la dernière requête a échoué.
  const createdId = useRef<number | null>(null);
  const topRef = useRef<HTMLOListElement>(null);
  const labels = documentLabels(fields.abroad);
  const deposit = listing.price === null ? null : listing.price * fields.depositMonths;

  function set(changes: Partial<ApplicationFields>) {
    createdId.current = null;
    setFields((current) => ({ ...current, ...changes }));
    setError(null);
  }

  function goTo(target: number) {
    if (target > step) {
      const problem = stepError(step, fields, localDate(new Date()));
      if (problem) {
        setError(problem);
        return;
      }
    }
    setError(null);
    setStep(target);
    topRef.current?.scrollIntoView?.({ block: "start" });
  }

  function choose(key: "idDocument" | "incomeProof", file: File | undefined) {
    if (!file) return;
    const problem = documentError(file);
    if (problem) setError(problem);
    else set({ [key]: file });
  }

  async function send() {
    setBusy(true);
    setError(null);
    try {
      createdId.current ??= (await apiRequest<SeekerApplication>("/applications", "POST", toFormData(listing.id, fields))).id;
      await apiRequest(`/applications/${createdId.current}/submit`, "POST");
      setDone(true);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Le dossier n’a pas été envoyé. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <section className="card flex flex-col gap-4 p-6">
        <div role="status" className="flex flex-col gap-2">
          <h2 className="title-section">Dossier envoyé</h2>
          <p className="text-ink-soft">
            Le propriétaire peut maintenant l’examiner. Sa réponse s’affichera dans « Mes demandes ».
          </p>
        </div>
        <div className="flex flex-wrap gap-3">
          <Link href="/mes-demandes" className="btn btn-primary">
            Suivre mon dossier
          </Link>
          {listing.owner_id !== null && (
            <WriteButton listingId={listing.id} recipientId={listing.owner_id} label="Écrire au propriétaire" />
          )}
        </div>
      </section>
    );
  }

  return (
    <div className="flex min-w-0 flex-col gap-5">
      <StepList ref={topRef} steps={STEPS} current={step} />

      <section className="card flex flex-col gap-5 p-6">
        {step === 1 && (
          <>
            <h2 className="title-section">Votre projet</h2>
            <div className="grid gap-4 sm:grid-cols-2">
              <label className="field">
                Date d’entrée souhaitée
                <input
                  className="control"
                  type="date"
                  min={localDate(new Date())}
                  value={fields.startDate}
                  onChange={(event) => set({ startDate: event.target.value })}
                />
              </label>
              <label className="field">
                Durée du bail
                <select
                  className="control"
                  value={fields.months}
                  onChange={(event) => set({ months: Number(event.target.value) as ApplicationFields["months"] })}
                >
                  <option value={12}>12 mois</option>
                  <option value={24}>24 mois</option>
                  <option value={36}>36 mois</option>
                </select>
              </label>
            </div>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Caution proposée</strong>
              <div role="group" aria-label="Caution proposée" className="flex flex-wrap gap-2">
                {([1, 2] as const).map((months) => (
                  <ChoiceChip key={months} active={fields.depositMonths === months} onClick={() => set({ depositMonths: months })}>
                    {months} mois de loyer
                  </ChoiceChip>
                ))}
              </div>
            </div>
            <div className="flex flex-col gap-2">
              <strong className="text-[15px]">Où vivez-vous actuellement ?</strong>
              <div role="group" aria-label="Où vivez-vous actuellement ?" className="flex flex-wrap gap-2">
                <ChoiceChip active={!fields.abroad} onClick={() => fields.abroad && set({ abroad: false, idDocument: null, incomeProof: null })}>
                  Au Cameroun
                </ChoiceChip>
                <ChoiceChip active={fields.abroad} onClick={() => !fields.abroad && set({ abroad: true, idDocument: null, incomeProof: null })}>
                  À l’étranger
                </ChoiceChip>
              </div>
            </div>
          </>
        )}

        {step === 2 && (
          <>
            <h2 className="title-section">Vos pièces</h2>
            <p className="text-ink-soft">
              {fields.abroad
                ? "Depuis l’étranger, nous demandons un passeport et vos relevés bancaires."
                : "Votre CNI et vos trois dernières fiches de paie, réunies dans un seul fichier."}
            </p>
            <DocumentPicker label={labels.id} file={fields.idDocument} onChoose={(file) => choose("idDocument", file)} />
            <DocumentPicker label={labels.income} file={fields.incomeProof} onChoose={(file) => choose("incomeProof", file)} />
            <p className="hint">Photo nette (JPG, PNG) ou PDF, 8 Mo au maximum. Le propriétaire ne voit jamais ces fichiers.</p>
          </>
        )}

        {step === 3 && (
          <>
            <h2 className="title-section">Votre garant</h2>
            <p className="text-ink-soft">
              {fields.abroad
                ? "Un garant est obligatoire quand vous vivez à l’étranger."
                : "Un garant est conseillé, mais vous pouvez continuer sans."}
            </p>
            <div className="grid gap-4 sm:grid-cols-2">
              <label className="field">
                Nom complet
                <input
                  className="control"
                  maxLength={255}
                  value={fields.guarantorName}
                  onChange={(event) => set({ guarantorName: event.target.value })}
                />
              </label>
              <label className="field">
                Téléphone
                <input
                  className="control"
                  type="tel"
                  value={fields.guarantorPhone}
                  onChange={(event) => set({ guarantorPhone: event.target.value })}
                />
              </label>
            </div>
            <label className="field">
              Lien avec vous
              <input
                className="control"
                maxLength={255}
                placeholder="Ex. : tante, employeur"
                value={fields.guarantorLink}
                onChange={(event) => set({ guarantorLink: event.target.value })}
              />
            </label>
            <p className="hint">Ses coordonnées ne sont pas transmises au propriétaire.</p>
          </>
        )}

        {step === 4 && (
          <>
            <h2 className="title-section">Relire et envoyer</h2>
            <dl className="grid gap-4 sm:grid-cols-2">
              {[
                ["Bien", listing.title],
                ["Entrée souhaitée", formatDate(fields.startDate)],
                ["Durée du bail", `${fields.months} mois`],
                ["Caution proposée", deposit === null ? `${fields.depositMonths} mois de loyer` : formatFcfa(deposit)],
                [labels.id, fields.idDocument?.name],
                [labels.income, fields.incomeProof?.name],
                ["Garant", fields.guarantorName.trim() || "Aucun"],
              ].map(([term, value]) => (
                <div key={term} className="min-w-0">
                  <dt className="text-[15px] text-ink-soft">{term}</dt>
                  <dd className="font-semibold [overflow-wrap:anywhere]">{value}</dd>
                </div>
              ))}
            </dl>
            <p className="text-ink-soft">
              Le dossier part directement au propriétaire. Vous pouvez le retirer tant qu’il n’a pas répondu. Aucun paiement ne
              vous est demandé pour le moment.
            </p>
          </>
        )}

        {error && <Notice tone="error">{error}</Notice>}

        <div className="flex flex-wrap items-center justify-between gap-3">
          {step > 1 ? (
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => goTo(step - 1)}>
              Retour
            </button>
          ) : (
            <span />
          )}
          {step < STEPS.length ? (
            <button type="button" className="btn btn-primary" onClick={() => goTo(step + 1)}>
              Continuer
            </button>
          ) : (
            <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void send()}>
              {busy ? "Envoi du dossier…" : "Envoyer mon dossier"}
            </button>
          )}
        </div>
      </section>
    </div>
  );
}
