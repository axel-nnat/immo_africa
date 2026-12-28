import type { Metadata } from "next";
import { MessagesView } from "@/components/messages/MessagesView";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Messages — ImmoAfrica" };

export default async function MessagesPage({ searchParams }: { searchParams: Promise<{ c?: string | string[] }> }) {
  const { c } = await searchParams;
  const selected = typeof c === "string" && /^[1-9]\d*$/.test(c) ? Number(c) : null;
  const { user } = await requireUser(selected ? `/messages?c=${selected}` : "/messages");

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Messages</h1>
      <MessagesView userId={user.id} initialConversationId={selected} />
    </main>
  );
}
