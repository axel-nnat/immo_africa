import type { Metadata } from "next";
import { LoginForm } from "@/components/auth/LoginForm";
import { safeNextPath } from "@/lib/session/types";

export const metadata: Metadata = { title: "Connexion — ImmoAfrica" };

export default async function LoginPage({ searchParams }: { searchParams: Promise<{ next?: string | string[] }> }) {
  const { next } = await searchParams;
  return (
    <main className="mx-auto w-full max-w-[600px] px-4 pb-18 pt-8 sm:px-6">
      <LoginForm nextPath={safeNextPath(typeof next === "string" ? next : null)} />
    </main>
  );
}
