"use client";

import { useEffect, useState, type FormEvent } from "react";
import { publicApiRequest } from "@/lib/api/client";
import { normalizePhone } from "@/lib/phone";
import { openSession } from "@/lib/session/openSession";
import type { SessionUser } from "@/lib/session/types";
import { Notice } from "@/components/primitives";

/** Connexion de l'équipe par numéro et mot de passe, sans code SMS. */
export function AdminLoginForm({ nextPath }: { nextPath: string | null }) {
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  // Déjà connecté en administrateur : pas besoin de redemander le mot de passe.
  useEffect(() => {
    let active = true;
    fetch("/api/session", { cache: "no-store" })
      .then((response) => response.json())
      .then((body: { user: SessionUser | null }) => {
        if (active && body.user?.role === "admin") window.location.replace(nextPath ?? "/admin/contacts");
      })
      .catch(() => undefined);
    return () => {
      active = false;
    };
  }, [nextPath]);

  async function submit(event: FormEvent) {
    event.preventDefault();
    const normalized = normalizePhone(phone);
    if (!normalized) {
      setError("Le numéro doit comporter 9 chiffres et commencer par 6.");
      return;
    }
    if (!password) {
      setError("Indiquez le mot de passe.");
      return;
    }
    setBusy(true);
    setError(null);
    try {
      const { token } = await publicApiRequest<{ token: string }>("/auth/admin-login", { phone: normalized, password });
      const user = await openSession(token);
      if (user.role !== "admin") throw new Error("Ce compte n’a pas accès à l’administration.");
      // Rechargement complet : l'en-tête et les pages privées relisent la session.
      window.location.assign(nextPath ?? "/admin/contacts");
    } catch (cause) {
      setPassword("");
      setError(cause instanceof Error ? cause.message : "La connexion a échoué. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="card flex flex-col gap-5 p-6 sm:p-9">
      <form onSubmit={submit} noValidate className="flex flex-col gap-[18px]">
        <div className="flex flex-col gap-2">
          <h1 className="title-page">Espace équipe</h1>
          <p className="text-ink-soft">Réservé à l’administration d’ImmoAfrica.</p>
        </div>
        <label className="field">
          Numéro (+237)
          <input
            className="control"
            type="tel"
            autoComplete="username"
            placeholder="6 00 00 00 00"
            value={phone}
            onChange={(event) => setPhone(event.target.value)}
          />
        </label>
        <label className="field">
          Mot de passe
          <input
            className="control"
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
          />
        </label>
        {error && <Notice tone="error">{error}</Notice>}
        <button type="submit" className="btn btn-primary" disabled={busy}>
          {busy ? "Connexion…" : "Se connecter"}
        </button>
      </form>
    </section>
  );
}
