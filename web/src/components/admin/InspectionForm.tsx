"use client";

import Link from "next/link";
import { useState } from "react";
import { IndiceChip, Notice } from "@/components/primitives";
import { NO_PHOTO_URL } from "@/components/search/ListingCard";
import { categoryPercent, inspectionIndex, type InspectionCategory, type Scores } from "@/lib/api/admin";
import { apiRequest } from "@/lib/api/client";

const MARKS = [0, 1, 2, 3, 4, 5];

export function InspectionForm({
  listing,
  categories,
}: {
  listing: { id: number; title: string; place: string; photo_url: string | null; indice: number | null };
  categories: InspectionCategory[];
}) {
  const [scores, setScores] = useState<Scores>({});
  const [warnings, setWarnings] = useState("");
  const [security, setSecurity] = useState("");
  const [busy, setBusy] = useState(false);
  const [saved, setSaved] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const total = categories.reduce((sum, category) => sum + category.criteria.length, 0);
  const missing = total - Object.keys(scores).length;
  const index = inspectionIndex(categories, scores);

  function lines(text: string, category: "esthetique" | "securite") {
    return text
      .split("\n")
      .map((line) => line.trim())
      .filter(Boolean)
      .map((description) => ({ category, description }));
  }

  async function save() {
    if (missing > 0) return setError(`Il reste ${missing} point${missing > 1 ? "s" : ""} à noter.`);
    setBusy(true);
    setError(null);
    try {
      await apiRequest(`/listings/${listing.id}/inspection`, "POST", {
        scores,
        risk_flags: [...lines(security, "securite"), ...lines(warnings, "esthetique")],
      });
      setSaved(true);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’inspection n’a pas été enregistrée. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="grid items-start gap-7 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]">
      <fieldset disabled={saved || busy} className="flex min-w-0 flex-col gap-6">
        <legend className="sr-only">Notes de l’inspection</legend>
        {categories.map((category) => {
          const percent = categoryPercent(category, scores);
          return (
            <section key={category.code} aria-label={category.label} className="card flex flex-col gap-3 p-6">
              <div className="flex flex-wrap items-baseline justify-between gap-3">
                <h2 className="title-section">{category.label}</h2>
                <span className="font-mono font-semibold text-indigo">{percent === null ? "À noter" : `${Math.round(percent)}/100`}</span>
              </div>
              <p className="hint">Poids : {category.weight} %</p>
              {category.criteria.map((criterion) => (
                <div key={criterion.id} className="flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-3">
                  <span className="min-w-0 flex-[1_1_220px]">{criterion.label}</span>
                  <div role="group" aria-label={`Note : ${criterion.label}`} className="flex gap-1">
                    {MARKS.map((mark) => (
                      <button
                        key={mark}
                        type="button"
                        aria-pressed={scores[criterion.id] === mark}
                        onClick={() => setScores({ ...scores, [criterion.id]: mark })}
                        className={`h-11 w-10 rounded-lg border font-mono ${
                          scores[criterion.id] === mark ? "border-forest bg-forest font-semibold text-white" : "border-control bg-surface"
                        }`}
                      >
                        {mark}
                      </button>
                    ))}
                  </div>
                </div>
              ))}
            </section>
          );
        })}
        <section className="card flex flex-col gap-5 p-6">
          <h2 className="title-section">Points de vigilance à afficher</h2>
          <label className="field">
            Sécurité
            <textarea className="control" rows={2} value={security} onChange={(event) => setSecurity(event.target.value)} />
          </label>
          <label className="field">
            Confort et état
            <textarea
              className="control"
              rows={3}
              placeholder="Ex. : pression d’eau plus faible au dernier étage"
              value={warnings}
              onChange={(event) => setWarnings(event.target.value)}
            />
            <span className="hint">Un point par ligne.</span>
          </label>
        </section>
      </fieldset>
      <section aria-label="Résultat" className="card flex flex-col gap-4 p-6 lg:sticky lg:top-6">
        <div className="flex items-center gap-4">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={listing.photo_url ?? NO_PHOTO_URL} alt="" className="h-16 w-20 rounded-[10px] object-cover" />
          <div className="min-w-0">
            <strong className="block">{listing.title}</strong>
            <span className="text-[15px] text-ink-soft">{listing.place}</span>
          </div>
        </div>
        {listing.indice !== null && !saved && (
          <p className="flex items-center gap-2 text-[15px]">
            Note actuelle <IndiceChip value={listing.indice} />
          </p>
        )}
        <div className="flex items-baseline justify-between gap-3">
          <span className="font-semibold">Indice ImmoAfrica</span>
          <span aria-live="polite" className="font-mono text-[34px] font-semibold text-indigo">
            {index}
            <span className="text-base">/100</span>
          </span>
        </div>
        {saved ? (
          <>
            <Notice tone="success">Inspection enregistrée. L’indice est visible sur l’annonce.</Notice>
            <Link href={`/annonce/${listing.id}`} className="btn btn-secondary">
              Voir l’annonce
            </Link>
          </>
        ) : (
          <>
            <p className="hint">{missing > 0 ? `${total - missing} points notés sur ${total}, de 0 (mauvais) à 5 (excellent).` : "Tous les points sont notés."}</p>
            {error && <Notice tone="error">{error}</Notice>}
            <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void save()}>
              Enregistrer l’inspection
            </button>
          </>
        )}
      </section>
    </div>
  );
}
