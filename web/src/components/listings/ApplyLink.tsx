"use client";

import Link from "next/link";
import { useSession } from "@/components/layout/SessionProvider";

/** Réservé aux visiteurs et aux locataires : les autres comptes ne peuvent pas déposer de dossier. */
export function ApplyLink({ listingId }: { listingId: number }) {
  const { user } = useSession();
  if (user && user.role !== "seeker" && user.role !== null) return null;
  return (
    <Link href={`/annonce/${listingId}/dossier`} className="btn btn-primary">
      Déposer mon dossier
    </Link>
  );
}
