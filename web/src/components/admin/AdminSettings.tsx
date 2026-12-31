"use client";

import { KeyRound, LogOut, Save, Trash2, UserPlus } from "lucide-react";
import { useEffect, useState, type FormEvent, type ReactNode } from "react";
import { Notice } from "@/components/primitives";
import {
  addTeamMember,
  changeAdminPassword,
  getTeam,
  removeTeamMember,
  saveSiteSettings,
  type TeamMember,
} from "@/lib/api/adminPanel";
import { normalizePhone } from "@/lib/phone";
import type { SiteSettings } from "@/lib/siteSettings";

type Message = { tone: "success" | "error"; text: string } | null;

function errorText(cause: unknown, fallback: string): string {
  return cause instanceof Error ? cause.message : fallback;
}

/** « +237677112233 » → « 6 77 11 22 33 », plus simple à relire et à corriger. */
function localPhone(phone: string | null): string {
  if (!phone) return "";
  const local = phone.replace(/^\+237/, "");
  return `${local.slice(0, 1)} ${local.slice(1).replace(/(\d{2})(?=\d)/g, "$1 ")}`;
}

function Section({ id, title, description, children }: { id: string; title: string; description: string; children: ReactNode }) {
  return (
    <section aria-labelledby={id} className="card flex flex-col gap-5 p-5 sm:p-7">
      <div className="flex flex-col gap-1">
        <h2 id={id} className="font-serif text-xl font-semibold">
          {title}
        </h2>
        <p className="text-ink-soft">{description}</p>
      </div>
      {children}
    </section>
  );
}

export function ContactSettingsForm({ initial }: { initial: SiteSettings }) {
  const [values, setValues] = useState({
    contact_whatsapp: localPhone(initial.contact_whatsapp),
    contact_phone: initial.contact_phone && initial.contact_phone !== initial.contact_whatsapp ? localPhone(initial.contact_phone) : "",
    contact_email: initial.contact_email ?? "",
    facebook_url: initial.facebook_url ?? "",
    instagram_url: initial.instagram_url ?? "",
    tiktok_url: initial.tiktok_url ?? "",
  });
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<Message>(null);

  const field = (key: keyof typeof values) => ({
    value: values[key],
    onChange: (event: { target: { value: string } }) => setValues((current) => ({ ...current, [key]: event.target.value })),
  });

  async function submit(event: FormEvent) {
    event.preventDefault();
    const whatsapp = normalizePhone(values.contact_whatsapp);
    const phone = values.contact_phone.trim() === "" ? null : normalizePhone(values.contact_phone);
    if (!whatsapp) {
      setMessage({ tone: "error", text: "Le numéro WhatsApp doit comporter 9 chiffres et commencer par 6." });
      return;
    }
    if (values.contact_phone.trim() !== "" && !phone) {
      setMessage({ tone: "error", text: "Le numéro d’appel doit comporter 9 chiffres et commencer par 6." });
      return;
    }
    setBusy(true);
    setMessage(null);
    try {
      await saveSiteSettings({
        contact_whatsapp: whatsapp,
        contact_phone: phone,
        contact_email: values.contact_email.trim() || null,
        facebook_url: values.facebook_url.trim() || null,
        instagram_url: values.instagram_url.trim() || null,
        tiktok_url: values.tiktok_url.trim() || null,
      });
      setMessage({ tone: "success", text: "Enregistré. Le site affiche déjà les nouvelles coordonnées." });
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "L’enregistrement a échoué.") });
    } finally {
      setBusy(false);
    }
  }

  return (
    <Section
      id="coordonnees"
      title="Coordonnées affichées sur le site"
      description="Les boutons WhatsApp, Appeler et le pied de page utilisent ces coordonnées."
    >
      <form onSubmit={submit} noValidate className="flex flex-col gap-4">
        <div className="grid gap-4 sm:grid-cols-2">
          <label className="field">
            Numéro WhatsApp (+237)
            <input className="control" type="tel" inputMode="tel" placeholder="6 00 00 00 00" {...field("contact_whatsapp")} />
            <span className="hint">Reçoit les messages des visiteurs.</span>
          </label>
          <label className="field">
            Numéro pour les appels (facultatif)
            <input className="control" type="tel" inputMode="tel" placeholder="Le même que WhatsApp" {...field("contact_phone")} />
            <span className="hint">Laissez vide pour utiliser le numéro WhatsApp.</span>
          </label>
          <label className="field sm:col-span-2">
            Email de contact (facultatif)
            <input className="control" type="email" inputMode="email" autoComplete="off" placeholder="contact@exemple.com" {...field("contact_email")} />
          </label>
        </div>

        <fieldset className="flex flex-col gap-4">
          <legend className="pb-2 font-semibold">Réseaux sociaux (facultatif)</legend>
          <div className="grid gap-4 sm:grid-cols-3">
            <label className="field">
              Facebook
              <input className="control" type="url" placeholder="https://facebook.com/…" {...field("facebook_url")} />
            </label>
            <label className="field">
              Instagram
              <input className="control" type="url" placeholder="https://instagram.com/…" {...field("instagram_url")} />
            </label>
            <label className="field">
              TikTok
              <input className="control" type="url" placeholder="https://tiktok.com/@…" {...field("tiktok_url")} />
            </label>
          </div>
          <span className="hint">Les icônes apparaissent dans le pied de page dès qu’un lien est rempli.</span>
        </fieldset>

        {message && <Notice tone={message.tone}>{message.text}</Notice>}
        <button type="submit" className="btn btn-primary self-start" disabled={busy}>
          <Save aria-hidden="true" size={18} />
          {busy ? "Enregistrement…" : "Enregistrer"}
        </button>
      </form>
    </Section>
  );
}

export function TeamManager() {
  const [members, setMembers] = useState<TeamMember[] | null>(null);
  const [version, setVersion] = useState(0);
  const [open, setOpen] = useState(false);
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<Message>(null);

  useEffect(() => {
    let active = true;
    getTeam()
      .then((items) => active && setMembers(items))
      .catch((cause: unknown) => active && setMessage({ tone: "error", text: errorText(cause, "Chargement impossible.") }));
    return () => {
      active = false;
    };
  }, [version]);

  async function add(event: FormEvent) {
    event.preventDefault();
    const normalized = normalizePhone(phone);
    if (name.trim().length < 2) return setMessage({ tone: "error", text: "Indiquez le nom." });
    if (!normalized) return setMessage({ tone: "error", text: "Le numéro doit comporter 9 chiffres et commencer par 6." });
    if (password.length < 12) return setMessage({ tone: "error", text: "Le mot de passe doit faire au moins 12 caractères." });
    setBusy(true);
    setMessage(null);
    try {
      await addTeamMember({ name: name.trim(), phone: normalized, password });
      setMessage({ tone: "success", text: `${name.trim()} peut se connecter avec son numéro et ce mot de passe. Transmettez-le-lui en privé.` });
      setName("");
      setPhone("");
      setPassword("");
      setOpen(false);
      setVersion((value) => value + 1);
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "L’ajout a échoué.") });
    } finally {
      setBusy(false);
    }
  }

  async function remove(member: TeamMember) {
    if (!window.confirm(`Retirer ${member.name ?? member.phone} de l’équipe ? Cette personne ne pourra plus se connecter.`)) return;
    setBusy(true);
    setMessage(null);
    try {
      await removeTeamMember(member.id);
      setMessage({ tone: "success", text: "Membre retiré de l’équipe." });
      setVersion((value) => value + 1);
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "Le retrait a échoué.") });
    } finally {
      setBusy(false);
    }
  }

  return (
    <Section id="equipe" title="Équipe" description="Les personnes qui peuvent se connecter à l’administration et publier des annonces.">
      {members === null && !message && <p className="text-ink-soft">Chargement…</p>}
      {members && (
        <ul className="flex flex-col divide-y divide-hairline rounded-[12px] border border-hairline">
          {members.map((member) => (
            <li key={member.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
              <span className="flex min-w-0 flex-col">
                <span className="font-semibold">
                  {member.name ?? "Sans nom"}
                  {member.is_me && <span className="ml-2 rounded-full bg-forest-tint px-2 py-0.5 text-xs font-semibold text-forest-ink">Vous</span>}
                  {member.is_main && <span className="ml-2 rounded-full bg-sand px-2 py-0.5 text-xs font-semibold text-sand-ink">Compte principal</span>}
                </span>
                <span className="font-mono text-sm text-ink-soft">{member.phone}</span>
              </span>
              {!member.is_me && !member.is_main && (
                <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void remove(member)}>
                  <Trash2 aria-hidden="true" size={16} />
                  Retirer
                </button>
              )}
            </li>
          ))}
        </ul>
      )}

      {message && <Notice tone={message.tone}>{message.text}</Notice>}

      {open ? (
        <form onSubmit={add} noValidate className="flex flex-col gap-4 rounded-[12px] bg-page p-4 sm:p-5">
          <strong>Ajouter un membre</strong>
          <div className="grid gap-4 sm:grid-cols-3">
            <label className="field">
              Nom
              <input className="control" autoComplete="off" value={name} onChange={(event) => setName(event.target.value)} />
            </label>
            <label className="field">
              Numéro (+237)
              <input className="control" type="tel" placeholder="6 00 00 00 00" value={phone} onChange={(event) => setPhone(event.target.value)} />
            </label>
            <label className="field">
              Mot de passe
              <input className="control" type="text" autoComplete="new-password" value={password} onChange={(event) => setPassword(event.target.value)} />
              <span className="hint">12 caractères au moins. Une phrase, c’est plus simple à retenir.</span>
            </label>
          </div>
          <div className="flex flex-wrap gap-3">
            <button type="submit" className="btn btn-primary" disabled={busy}>
              {busy ? "Ajout…" : "Ajouter"}
            </button>
            <button type="button" className="btn btn-secondary" onClick={() => setOpen(false)}>
              Annuler
            </button>
          </div>
        </form>
      ) : (
        <button type="button" className="btn btn-secondary self-start" onClick={() => setOpen(true)}>
          <UserPlus aria-hidden="true" size={18} />
          Ajouter un membre
        </button>
      )}
    </Section>
  );
}

export function PasswordForm() {
  const [current, setCurrent] = useState("");
  const [next, setNext] = useState("");
  const [confirm, setConfirm] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<Message>(null);

  async function submit(event: FormEvent) {
    event.preventDefault();
    if (next.length < 12) return setMessage({ tone: "error", text: "Le nouveau mot de passe doit faire au moins 12 caractères." });
    if (next !== confirm) return setMessage({ tone: "error", text: "Les deux mots de passe ne sont pas identiques." });
    setBusy(true);
    setMessage(null);
    try {
      await changeAdminPassword({ current_password: current, password: next, password_confirmation: confirm });
      setMessage({ tone: "success", text: "Mot de passe modifié. Vos autres appareils devront se reconnecter." });
      setCurrent("");
      setNext("");
      setConfirm("");
    } catch (cause) {
      setMessage({ tone: "error", text: errorText(cause, "Le changement a échoué.") });
    } finally {
      setBusy(false);
    }
  }

  return (
    <Section id="mot-de-passe" title="Mon mot de passe" description="Celui que vous utilisez pour entrer dans l’administration.">
      <form onSubmit={submit} noValidate className="flex flex-col gap-4">
        <div className="grid gap-4 sm:grid-cols-3">
          <label className="field">
            Mot de passe actuel
            <input className="control" type="password" autoComplete="current-password" value={current} onChange={(event) => setCurrent(event.target.value)} />
          </label>
          <label className="field">
            Nouveau mot de passe
            <input className="control" type="password" autoComplete="new-password" value={next} onChange={(event) => setNext(event.target.value)} />
          </label>
          <label className="field">
            Confirmez
            <input className="control" type="password" autoComplete="new-password" value={confirm} onChange={(event) => setConfirm(event.target.value)} />
          </label>
        </div>
        {message && <Notice tone={message.tone}>{message.text}</Notice>}
        <button type="submit" className="btn btn-primary self-start" disabled={busy}>
          <KeyRound aria-hidden="true" size={18} />
          {busy ? "Modification…" : "Changer le mot de passe"}
        </button>
      </form>
    </Section>
  );
}

export function LogoutButton() {
  const [busy, setBusy] = useState(false);
  const [failed, setFailed] = useState(false);

  async function logout() {
    setBusy(true);
    setFailed(false);
    try {
      const response = await fetch("/api/session", { method: "DELETE" });
      if (!response.ok) throw new Error();
      window.location.replace("/");
    } catch {
      setFailed(true);
      setBusy(false);
    }
  }

  return (
    <div className="flex flex-col items-start gap-3">
      <button type="button" className="btn btn-danger" disabled={busy} onClick={() => void logout()}>
        <LogOut aria-hidden="true" size={18} />
        Se déconnecter
      </button>
      {failed && <Notice tone="error">La déconnexion a échoué. Vérifiez votre réseau et réessayez.</Notice>}
    </div>
  );
}
