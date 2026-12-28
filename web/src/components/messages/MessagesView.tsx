"use client";

import Link from "next/link";
import { useCallback, useEffect, useRef, useState, type FormEvent } from "react";
import { Notice } from "@/components/primitives";
import {
  getConversations,
  getMessages,
  sendText,
  type ApiConversation,
  type ApiMessage,
} from "@/lib/api/messages";

const REFRESH_MS = 10_000;

const TIME = new Intl.DateTimeFormat("fr-FR", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });

/** Fusionne sans doublon et remet dans l'ordre chronologique. */
export function mergeMessages(current: ApiMessage[], incoming: ApiMessage[]): ApiMessage[] {
  const byId = new Map([...current, ...incoming].map((message) => [message.id, message]));
  return [...byId.values()].sort((a, b) => a.id - b.id);
}

function messageText(message: ApiMessage): string {
  if (message.content) return message.content;
  if (message.type === "photo") return "Photo";
  if (message.type === "visit_request") return "Demande de visite";
  return "Annonce partagée";
}

function Thread({ conversation, userId }: { conversation: ApiConversation; userId: number }) {
  const [messages, setMessages] = useState<ApiMessage[] | null>(null);
  const [oldestPage, setOldestPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [text, setText] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const endRef = useRef<HTMLDivElement>(null);
  const other = conversation.other_participant;
  const newestId = messages?.at(-1)?.id;

  useEffect(() => {
    let active = true;
    const refresh = async () => {
      if (document.hidden) return;
      try {
        const page = await getMessages(conversation.id);
        if (!active) return;
        setMessages((current) => mergeMessages(current ?? [], page.data));
        setLastPage(page.meta.last_page);
        setError(null);
      } catch (cause) {
        if (active) setError(cause instanceof Error ? cause.message : "Messages indisponibles.");
      }
    };
    void refresh();
    const timer = window.setInterval(() => void refresh(), REFRESH_MS);
    return () => {
      active = false;
      window.clearInterval(timer);
    };
  }, [conversation.id]);

  useEffect(() => {
    endRef.current?.scrollIntoView?.({ block: "nearest" });
  }, [newestId]);

  async function loadOlder() {
    setBusy(true);
    try {
      const page = await getMessages(conversation.id, oldestPage + 1);
      setMessages((current) => mergeMessages(current ?? [], page.data));
      setOldestPage(oldestPage + 1);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Messages indisponibles.");
    } finally {
      setBusy(false);
    }
  }

  async function submit(event: FormEvent) {
    event.preventDefault();
    const content = text.trim();
    if (!content) return;
    setBusy(true);
    setError(null);
    try {
      const message = await sendText(conversation.id, content);
      setMessages((current) => mergeMessages(current ?? [], [message]));
      setText("");
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Le message n’a pas été envoyé.");
    } finally {
      setBusy(false);
    }
  }

  function author(message: ApiMessage): { name: string; style: string } {
    if (message.sender_id === userId) return { name: "Vous", style: "self-end bg-forest text-white" };
    if (message.sender_id === other.id) return { name: other.display_name, style: "self-start bg-sand" };
    return { name: "Réponse automatique", style: "self-start bg-indigo-tint" };
  }

  return (
    <section aria-label="Conversation" className="flex min-w-0 flex-col">
      <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-hairline px-5 py-4">
        <div>
          <strong className="block text-lg">{other.display_name}</strong>
          <Link href={`/annonce/${conversation.listing_id}`} className="text-[15px] text-ink-soft underline-offset-4 hover:underline">
            {conversation.listing_title ?? "Voir l’annonce"}
          </Link>
        </div>
        <span className="font-mono font-medium">{conversation.phone_numbers_visible && other.phone ? other.phone : "6 •• •• •• ••"}</span>
      </div>
      {!conversation.phone_numbers_visible && (
        <p className="bg-ocre-tint px-5 py-3 text-[15px] text-ocre-ink">
          Les numéros restent masqués. Échangez ici pour garder une trace de ce qui est convenu.
        </p>
      )}
      <div aria-live="polite" className="flex max-h-[55vh] min-h-[340px] flex-col gap-3.5 overflow-y-auto px-5 py-6">
        {oldestPage < lastPage && (
          <button type="button" className="btn btn-secondary self-center" disabled={busy} onClick={() => void loadOlder()}>
            Messages précédents
          </button>
        )}
        {messages === null && !error && <p className="text-ink-soft">Chargement…</p>}
        {messages?.length === 0 && <p className="text-ink-soft">Aucun message pour le moment.</p>}
        {messages?.map((message) => {
          const { name, style } = author(message);
          return (
            <div key={message.id} className={`max-w-[78%] whitespace-pre-wrap break-words rounded-[14px] px-4 py-3 ${style}`}>
              <span className="block text-[13px] font-semibold">
                {name} <span className="font-normal">· {TIME.format(new Date(message.created_at))}</span>
              </span>
              {messageText(message)}
            </div>
          );
        })}
        <div ref={endRef} />
      </div>
      <form onSubmit={submit} className="mt-auto flex flex-col gap-3 border-t border-hairline px-5 py-4">
        {error && <Notice tone="error">{error}</Notice>}
        <div className="flex flex-wrap items-end gap-3">
          <label className="field flex-[1_1_240px]">
            Votre message
            <input
              className="control"
              maxLength={4000}
              placeholder="Écrivez ici"
              value={text}
              onChange={(event) => setText(event.target.value)}
            />
          </label>
          <button type="submit" className="btn btn-primary" disabled={busy || !text.trim()}>
            Envoyer
          </button>
        </div>
      </form>
    </section>
  );
}

export function MessagesView({ userId, initialConversationId }: { userId: number; initialConversationId: number | null }) {
  const [conversations, setConversations] = useState<ApiConversation[] | null>(null);
  const [selectedId, setSelectedId] = useState(initialConversationId);
  const [pages, setPages] = useState({ current: 1, last: 1 });
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async (page: number) => {
    try {
      const result = await getConversations(page);
      setConversations((current) => (page === 1 ? result.data : [...(current ?? []), ...result.data]));
      setPages({ current: result.meta.current_page, last: result.meta.last_page });
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Conversations indisponibles.");
    }
  }, []);

  useEffect(() => {
    // eslint-disable-next-line react-hooks/set-state-in-effect -- l'état n'est modifié qu'après la réponse du réseau
    void load(1);
  }, [load]);

  if (error) return <Notice tone="error">{error}</Notice>;
  if (conversations === null) return <p className="text-ink-soft">Chargement…</p>;
  if (conversations.length === 0) {
    return (
      <div className="card flex flex-col items-start gap-3 p-6">
        <h2 className="title-section">Aucune conversation</h2>
        <p className="text-ink-soft">Ouvrez une annonce et posez une question : l’échange apparaîtra ici.</p>
        <Link href="/recherche" className="btn btn-primary">
          Voir les annonces
        </Link>
      </div>
    );
  }

  const selected = conversations.find((conversation) => conversation.id === selectedId) ?? conversations[0];

  return (
    <div className="card grid overflow-hidden md:grid-cols-[minmax(240px,1fr)_minmax(0,2.4fr)]">
      <nav aria-label="Conversations" className="flex max-h-60 flex-col overflow-y-auto border-b border-hairline md:max-h-none md:border-b-0 md:border-r">
        {conversations.map((conversation) => (
          <button
            key={conversation.id}
            type="button"
            aria-pressed={conversation.id === selected.id}
            onClick={() => setSelectedId(conversation.id)}
            className={`border-b border-hairline px-5 py-4 text-left text-[15px] ${
              conversation.id === selected.id ? "bg-forest-tint" : "hover:bg-page"
            }`}
          >
            <strong className="block text-base">{conversation.other_participant.display_name}</strong>
            <span className="text-ink-soft">{conversation.listing_title ?? "Annonce retirée"}</span>
          </button>
        ))}
        {pages.current < pages.last && (
          <button type="button" className="link min-h-11 px-5" onClick={() => void load(pages.current + 1)}>
            Plus anciennes
          </button>
        )}
      </nav>
      <Thread key={selected.id} conversation={selected} userId={userId} />
    </div>
  );
}
