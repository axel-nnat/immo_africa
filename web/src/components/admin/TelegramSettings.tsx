"use client";

import { BellRing, CircleCheck, Send } from "lucide-react";
import { useEffect, useState, type FormEvent } from "react";
import { Notice } from "@/components/primitives";
import { disableTelegram, getNotificationState, saveTelegramToken, testTelegram, type NotificationState } from "@/lib/api/adminPanel";

type Message = { tone: "success" | "error"; text: string } | null;

/**
 * Alertes Telegram (gratuites) : un message sur le téléphone dès qu'un
 * visiteur laisse son numéro. La clé du robot est gardée chiffrée.
 */
export function TelegramSettings() {
  const [state, setState] = useState<NotificationState | null>(null);
  const [token, setToken] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState<Message>(null);

  useEffect(() => {
    getNotificationState()
      .then(setState)
      .catch(() => setState({ telegram_configured: false, telegram_linked: false }));
  }, []);

  async function act(action: () => Promise<NotificationState>, success: string) {
    setBusy(true);
    setMessage(null);
    try {
      setState(await action());
      setMessage({ tone: "success", text: success });
    } catch (cause) {
      setMessage({ tone: "error", text: cause instanceof Error ? cause.message : "L’action a échoué." });
    } finally {
      setBusy(false);
    }
  }

  function submit(event: FormEvent) {
    event.preventDefault();
    const value = token.trim();
    void act(() => saveTelegramToken(value), "Robot enregistré. Ouvrez-le sur Telegram, envoyez « /start », puis touchez « Tester ».").then(() => setToken(""));
  }

  return (
    <section aria-labelledby="alertes" className="card flex flex-col gap-4 p-5 sm:p-7">
      <div className="flex flex-col gap-1">
        <h2 id="alertes" className="inline-flex items-center gap-2 font-serif text-xl font-semibold">
          <BellRing aria-hidden="true" size={20} className="text-forest" />
          Alertes sur Telegram
        </h2>
        <p className="text-ink-soft">Recevez un message sur votre téléphone dès qu’un visiteur laisse son numéro. Gratuit.</p>
      </div>

      {state === null ? (
        <p className="text-ink-soft">Chargement…</p>
      ) : state.telegram_linked ? (
        <div className="flex flex-wrap items-center gap-3">
          <span className="inline-flex items-center gap-2 font-semibold text-forest">
            <CircleCheck aria-hidden="true" size={20} />
            Alertes activées
          </span>
          <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void act(testTelegram, "Message de test envoyé sur Telegram.")}>
            <Send aria-hidden="true" size={16} />
            Envoyer un test
          </button>
          <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void act(disableTelegram, "Alertes désactivées.")}>
            Désactiver
          </button>
        </div>
      ) : (
        <>
          <ol className="flex list-decimal flex-col gap-1.5 pl-5 text-[15px] text-ink-soft">
            <li>
              Sur Telegram, ouvrez <strong>@BotFather</strong>, envoyez <strong>/newbot</strong> et choisissez un nom (par exemple « Alertes ImmoAfrica »).
            </li>
            <li>BotFather vous donne une clé qui ressemble à 123456789:AAE… : collez-la ci-dessous.</li>
            <li>
              Ouvrez votre nouveau robot, envoyez-lui <strong>/start</strong>, puis touchez « Tester ».
            </li>
          </ol>
          {!state.telegram_configured ? (
            <form onSubmit={submit} className="flex flex-wrap items-end gap-3">
              <label className="field min-w-[240px] flex-1">
                Clé du robot
                <input className="control font-mono" autoComplete="off" spellCheck={false} value={token} onChange={(event) => setToken(event.target.value)} />
              </label>
              <button type="submit" className="btn btn-primary" disabled={busy || token.trim() === ""}>
                Enregistrer
              </button>
            </form>
          ) : (
            <div className="flex flex-wrap gap-3">
              <button type="button" className="btn btn-primary" disabled={busy} onClick={() => void act(testTelegram, "C’est relié : un message de test vient d’arriver sur Telegram.")}>
                <Send aria-hidden="true" size={16} />
                Tester
              </button>
              <button type="button" className="btn btn-secondary" disabled={busy} onClick={() => void act(disableTelegram, "Clé retirée.")}>
                Changer de robot
              </button>
            </div>
          )}
        </>
      )}
      {message && <Notice tone={message.tone}>{message.text}</Notice>}
    </section>
  );
}
