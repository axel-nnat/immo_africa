import type { Metadata } from "next";
import { AdminLoginForm } from "@/components/auth/AdminLoginForm";
import { safeNextPath } from "@/lib/session/types";

export const metadata: Metadata = {
  title: "Espace équipe — ImmoAfrica",
  robots: { index: false, follow: false },
};

export default async function AdminLoginPage({ searchParams }: { searchParams: Promise<{ next?: string | string[] }> }) {
  const { next } = await searchParams;
  return (
    <main className="mx-auto w-full max-w-[600px] px-4 pb-18 pt-8 sm:px-6">
      <AdminLoginForm nextPath={safeNextPath(typeof next === "string" ? next : null)} />
    </main>
  );
}
