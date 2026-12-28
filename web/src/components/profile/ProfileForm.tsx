"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";
import { apiRequest } from "@/lib/api/client";
import { normalizePhone } from "@/lib/phone";
import { Notice } from "@/components/primitives";
import type { SessionUser, UserRole } from "@/lib/session/types";

const ROLE_LABELS: Record<UserRole, string> = {
  seeker: "Je cherche un bien",
  owner: "Propriétaire",
  agent: "Agent",
  admin: "Administrateur",
};

export function ProfileForm({ user }: { user: SessionUser }) {
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<{ tone: "success" | "error"; text: string } | null>(null);

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = new FormData(event.currentTarget);
    const value = (key: string) => String(form.get(key) ?? "").trim();
    const whatsapp = value("whatsapp_number");
    if (value("name").length < 2) {
      setMessage({ tone: "error", text: "Indiquez votre nom." });
      return;
    }
    if (whatsapp && !normalizePhone(whatsapp)) {
      setMessage({ tone: "error", text: "Le numéro WhatsApp doit comporter 9 chiffres et commencer par 6." });
      return;
    }
    setBusy(true);
    setMessage(null);
    try {
      await apiRequest("/users/me", "PATCH", {
        name: value("name"),
        city: value("city") || null,
        email: value("email") || null,
        whatsapp_number: whatsapp ? normalizePhone(whatsapp) : null,
      });
      setMessage({ tone: "success", text: "Profil enregistré." });
    } catch (cause) {
      setMessage({ tone: "error", text: cause instanceof Error ? cause.message : "L’enregistrement a échoué." });
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    setBusy(true);
    try {
      const response = await fetch("/api/session", { method: "DELETE" });
      if (!response.ok) throw new Error();
      window.location.replace("/");
    } catch {
      setMessage({ tone: "error", text: "La déconnexion a échoué. Vérifiez votre réseau et réessayez." });
      setBusy(false);
    }
  }

  return (
    <>
      <section className="card flex flex-col gap-4 p-6">
        <dl className="grid gap-4 sm:grid-cols-2">
          <div>
            <dt className="text-[15px] text-ink-soft">Numéro de connexion</dt>
            <dd className="font-mono font-semibold">{user.phone}</dd>
          </div>
          <div>
            <dt className="text-[15px] text-ink-soft">Type de compte</dt>
            <dd className="font-semibold">
              {user.role ? (
                ROLE_LABELS[user.role]
              ) : (
                <Link href="/connexion" className="link">
                  À choisir
                </Link>
              )}
            </dd>
          </div>
        </dl>
      </section>

      <form onSubmit={submit} noValidate className="card flex flex-col gap-5 p-6">
        <h2 className="title-section">Mes informations</h2>
        <label className="field">
          Nom
          <input className="control" name="name" autoComplete="name" maxLength={191} defaultValue={user.name ?? ""} />
          <span className="hint">Les autres voient votre prénom et une initiale.</span>
        </label>
        <label className="field">
          Ville
          <input className="control" name="city" autoComplete="address-level2" maxLength={100} defaultValue={user.city ?? ""} />
        </label>
        <label className="field">
          Adresse e-mail (facultatif)
          <input className="control" name="email" type="email" autoComplete="email" defaultValue={user.email ?? ""} />
        </label>
        <label className="field">
          Numéro WhatsApp (facultatif)
          <input className="control" name="whatsapp_number" type="tel" defaultValue={user.whatsapp_number ?? ""} />
        </label>
        {message && <Notice tone={message.tone}>{message.text}</Notice>}
        <button type="submit" className="btn btn-primary self-start" disabled={busy}>
          Enregistrer
        </button>
      </form>

      <button type="button" className="btn btn-danger self-start" disabled={busy} onClick={() => void logout()}>
        Se déconnecter
      </button>
    </>
  );
}
