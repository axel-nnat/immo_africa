"use client";

import { useEffect, useState, type FormEvent } from "react";
import { apiRequest, publicApiRequest } from "@/lib/api/client";
import { normalizePhone } from "@/lib/phone";
import { homeForRole, type SessionUser, type UserRole } from "@/lib/session/types";
import { Notice } from "@/components/primitives";

type Step = "phone" | "code" | "identity";

const ROLES: { value: UserRole; title: string; text: string }[] = [
  { value: "seeker", title: "Chercher un bien", text: "Logement, local ou lieu de réception" },
  { value: "owner", title: "Louer mon bien", text: "Publier et gérer vos annonces" },
  { value: "agent", title: "Représenter des propriétaires", text: "Compte agent, à faire certifier avant de publier" },
];

async function openSession(token: string): Promise<SessionUser> {
  const response = await fetch("/api/session", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ token }),
  });
  const body = (await response.json().catch(() => null)) as { user?: SessionUser; message?: string } | null;
  if (!response.ok || !body?.user) throw new Error(body?.message ?? "La connexion a échoué. Réessayez.");
  return body.user;
}

export function LoginForm({ nextPath }: { nextPath: string | null }) {
  const [step, setStep] = useState<Step>("phone");
  const [phone, setPhone] = useState("");
  const [code, setCode] = useState("");
  const [name, setName] = useState("");
  const [role, setRole] = useState<UserRole | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [resent, setResent] = useState(false);

  // Une inscription interrompue avant le choix du rôle reprend à la dernière étape.
  useEffect(() => {
    let active = true;
    fetch("/api/session", { cache: "no-store" })
      .then((response) => response.json())
      .then((body: { user: SessionUser | null }) => {
        if (!active || !body.user) return;
        if (body.user.role === null) setStep("identity");
        else window.location.replace(nextPath ?? homeForRole(body.user.role));
      })
      .catch(() => undefined);
    return () => {
      active = false;
    };
  }, [nextPath]);

  // Rechargement complet : l'en-tête et les pages privées relisent la session.
  function enter(user: SessionUser) {
    window.location.assign(nextPath ?? homeForRole(user.role));
  }

  async function run(action: () => Promise<void>) {
    setBusy(true);
    setError(null);
    setResent(false);
    try {
      await action();
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Une erreur est survenue. Réessayez.");
    } finally {
      setBusy(false);
    }
  }

  function submitPhone(event: FormEvent) {
    event.preventDefault();
    const normalized = normalizePhone(phone);
    if (!normalized) {
      setError("Le numéro doit comporter 9 chiffres et commencer par 6.");
      return;
    }
    void run(async () => {
      await publicApiRequest("/auth/request-otp", { phone: normalized });
      setCode("");
      setStep("code");
    });
  }

  function resend() {
    void run(async () => {
      await publicApiRequest("/auth/request-otp", { phone: normalizePhone(phone) });
      setCode("");
      setResent(true);
    });
  }

  function submitCode(event: FormEvent) {
    event.preventDefault();
    if (!/^\d{6}$/.test(code.trim())) {
      setError("Le code comporte 6 chiffres.");
      return;
    }
    void run(async () => {
      const { token } = await publicApiRequest<{ token: string }>("/auth/verify-otp", {
        phone: normalizePhone(phone),
        code: code.trim(),
      });
      const user = await openSession(token);
      if (user.role === null) setStep("identity");
      else enter(user);
    });
  }

  function submitIdentity(event: FormEvent) {
    event.preventDefault();
    if (name.trim().length < 2) {
      setError("Indiquez votre nom.");
      return;
    }
    if (!role) {
      setError("Choisissez ce que vous voulez faire.");
      return;
    }
    void run(async () => {
      enter(await apiRequest<SessionUser>("/auth/register", "POST", { name: name.trim(), role }));
    });
  }

  const stepNumber = { phone: 1, code: 2, identity: 3 }[step];

  return (
    <section className="card flex flex-col gap-5 p-6 sm:p-9">
      <span className="font-mono font-medium text-ink-soft">Étape {stepNumber} sur 3</span>

      {step === "phone" && (
        <form onSubmit={submitPhone} noValidate className="flex flex-col gap-[18px]">
          <div className="flex flex-col gap-2">
            <h1 className="title-page">Votre numéro de téléphone</h1>
            <p className="text-ink-soft">
              Il sert à vous connecter, sans mot de passe. Première visite ? Votre compte se crée tout seul.
            </p>
          </div>
          <label className="field">
            Numéro (+237)
            <input
              className="control"
              type="tel"
              autoComplete="tel-national"
              placeholder="6 00 00 00 00"
              value={phone}
              onChange={(event) => setPhone(event.target.value)}
            />
            <span className="hint">Nous envoyons un code par SMS.</span>
          </label>
          {error && <Notice tone="error">{error}</Notice>}
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? "Envoi…" : "Recevoir le code"}
          </button>
        </form>
      )}

      {step === "code" && (
        <form onSubmit={submitCode} noValidate className="flex flex-col gap-[18px]">
          <div className="flex flex-col gap-2">
            <h1 className="title-page">Entrez le code reçu</h1>
            <p className="text-ink-soft">Envoyé au {normalizePhone(phone)}. Il est valable 5 minutes, avec 3 essais.</p>
          </div>
          <label className="field">
            Code à 6 chiffres
            <input
              className="control font-mono tracking-[0.3em]"
              inputMode="numeric"
              autoComplete="one-time-code"
              maxLength={6}
              value={code}
              onChange={(event) => setCode(event.target.value.replace(/\D/g, ""))}
            />
          </label>
          {error && <Notice tone="error">{error}</Notice>}
          {resent && <Notice tone="success">Un nouveau code vient d’être envoyé.</Notice>}
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? "Vérification…" : "Valider"}
          </button>
          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              className="btn btn-secondary"
              disabled={busy}
              onClick={() => {
                setStep("phone");
                setError(null);
              }}
            >
              Changer de numéro
            </button>
            <button type="button" className="btn btn-secondary" disabled={busy} onClick={resend}>
              Renvoyer le code
            </button>
          </div>
        </form>
      )}

      {step === "identity" && (
        <form onSubmit={submitIdentity} noValidate className="flex flex-col gap-[18px]">
          <h1 className="title-page">Faisons connaissance</h1>
          <label className="field">
            Votre nom
            <input className="control" autoComplete="name" value={name} onChange={(event) => setName(event.target.value)} />
            <span className="hint">Les autres voient votre prénom et une initiale.</span>
          </label>
          <div role="group" aria-label="Que voulez-vous faire ?" className="flex flex-col gap-2.5">
            <strong className="text-[15px]">Que voulez-vous faire ?</strong>
            {ROLES.map((option) => (
              <button
                key={option.value}
                type="button"
                aria-pressed={role === option.value}
                onClick={() => setRole(option.value)}
                className={`flex flex-col gap-1 rounded-xl border-2 px-[18px] py-4 text-left text-[15px] ${
                  role === option.value ? "border-forest bg-forest-tint" : "border-hairline bg-surface hover:border-control"
                }`}
              >
                <strong className="text-[17px]">{option.title}</strong>
                <span className="text-ink-soft">{option.text}</span>
              </button>
            ))}
            <span className="hint">Ce choix est définitif pour ce numéro.</span>
          </div>
          {error && <Notice tone="error">{error}</Notice>}
          <button type="submit" className="btn btn-primary" disabled={busy}>
            {busy ? "Enregistrement…" : "Entrer dans mon espace"}
          </button>
        </form>
      )}
    </section>
  );
}
