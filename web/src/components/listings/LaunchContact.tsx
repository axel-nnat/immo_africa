"use client";

import { CircleCheck, PhoneCall } from "lucide-react";
import { useState, type FormEvent } from "react";
import { SiWhatsapp } from "react-icons/si";
import { publicApiRequest } from "@/lib/api/client";
import { normalizePhone } from "@/lib/phone";
import { Notice } from "@/components/primitives";
import { useContact } from "@/components/layout/SiteSettingsProvider";

/**
 * Contact sans compte, pendant la phase de lancement : WhatsApp en un clic,
 * ou « Être rappelé » pour le visiteur qui préfère laisser son numéro.
 */
export function LaunchContact({
  listingId,
  whatsappMessage,
  callbackTitle = "Être rappelé",
  defaultMessage = "",
}: {
  listingId?: number;
  whatsappMessage: string;
  callbackTitle?: string;
  defaultMessage?: string;
}) {
  const [open, setOpen] = useState(false);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [message, setMessage] = useState(defaultMessage);
  const [website, setWebsite] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [sent, setSent] = useState(false);

  const whatsapp = useContact().whatsappLink(whatsappMessage);

  async function submit(event: FormEvent) {
    event.preventDefault();
    const normalized = normalizePhone(phone);
    if (name.trim().length < 2) {
      setError("Indiquez votre nom.");
      return;
    }
    if (!normalized) {
      setError("Le numéro doit comporter 9 chiffres et commencer par 6.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await publicApiRequest("/contact-requests", {
        name: name.trim(),
        phone: normalized,
        message: message.trim() || null,
        listing_id: listingId ?? null,
        website,
      });
      setSent(true);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "L’envoi a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col gap-3">
      {whatsapp && (
        <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
          <SiWhatsapp aria-hidden="true" size={18} />
          Écrire sur WhatsApp
        </a>
      )}

      {sent ? (
        <Notice tone="success">
          <span className="inline-flex items-start gap-2">
            <CircleCheck aria-hidden="true" size={20} className="mt-0.5 shrink-0" />
            <span>Merci ! Nous vous rappelons très vite au {normalizePhone(phone)}.</span>
          </span>
        </Notice>
      ) : !open ? (
        <button type="button" className={`btn ${whatsapp ? "btn-secondary" : "btn-primary"}`} onClick={() => setOpen(true)}>
          <PhoneCall aria-hidden="true" size={18} />
          {callbackTitle}
        </button>
      ) : (
        <form onSubmit={submit} noValidate className="flex flex-col gap-3">
          <strong>{callbackTitle}</strong>
          <label className="field">
            Votre nom
            <input className="control" autoComplete="name" value={name} onChange={(event) => setName(event.target.value)} />
          </label>
          <label className="field">
            Votre numéro (+237)
            <input
              className="control"
              type="tel"
              autoComplete="tel-national"
              placeholder="6 00 00 00 00"
              value={phone}
              onChange={(event) => setPhone(event.target.value)}
            />
            <span className="hint">Nous vous rappelons par téléphone ou sur WhatsApp.</span>
          </label>
          <label className="field">
            Message (facultatif)
            <textarea
              className="control min-h-24"
              maxLength={1000}
              value={message}
              onChange={(event) => setMessage(event.target.value)}
            />
          </label>
          {/* Piège à robots : invisible pour les visiteurs. */}
          <label className="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
            Site web
            <input tabIndex={-1} autoComplete="off" value={website} onChange={(event) => setWebsite(event.target.value)} />
          </label>
          {error && <Notice tone="error">{error}</Notice>}
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? "Envoi…" : "Envoyer"}
          </button>
          <p className="hint">Votre numéro sert uniquement à vous recontacter au sujet de votre demande.</p>
        </form>
      )}
    </div>
  );
}
