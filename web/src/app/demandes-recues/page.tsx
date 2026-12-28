import type { Metadata } from "next";
import { ReceivedApplications } from "@/components/applications/ReceivedApplications";
import { ArrivalCheck } from "@/components/bookings/ArrivalCheck";
import { ReceivedBookings } from "@/components/bookings/ReceivedBookings";
import { Pagination, parsePage } from "@/components/Pagination";
import { Notice } from "@/components/primitives";
import { parseTab, TabLinks } from "@/components/TabLinks";
import { mapOwnerApplication } from "@/lib/api/applications";
import type { Booking } from "@/lib/api/bookings";
import { loadApplications } from "@/lib/session/applications";
import { loadList } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";
import { PUBLISHER_ROLES } from "@/lib/session/types";

export const metadata: Metadata = { title: "Demandes reçues — ImmoAfrica" };

const PATH = "/demandes-recues";
const TABS = [
  ["dossiers", "Dossiers de location"],
  ["reservations", "Réservations"],
  ["arrivee", "Vérifier une arrivée"],
] as const;

function Unavailable() {
  return <Notice tone="error">Cette liste ne s’affiche pas pour le moment. Rechargez la page dans quelques instants.</Notice>;
}

async function Applications({ token, page }: { token: string; page: number }) {
  const result = await loadApplications(token, page, mapOwnerApplication);
  if (!result) return <Unavailable />;
  return (
    <>
      <ReceivedApplications applications={result.applications} />
      <Pagination path={PATH} page={page} lastPage={result.lastPage} />
    </>
  );
}

async function Bookings({ token, page }: { token: string; page: number }) {
  const result = await loadList<Booking>("/bookings", token, page);
  if (!result) return <Unavailable />;
  return (
    <>
      <ReceivedBookings bookings={result.items} />
      <Pagination path={PATH} query="onglet=reservations&" page={page} lastPage={result.lastPage} />
    </>
  );
}

export default async function ReceivedRequestsPage({
  searchParams,
}: {
  searchParams: Promise<{ page?: string | string[]; onglet?: string | string[] }>;
}) {
  const query = await searchParams;
  const tab = parseTab(query.onglet, TABS);
  const { token } = await requireUser(tab === TABS[0][0] ? PATH : `${PATH}?onglet=${tab}`, PUBLISHER_ROLES);
  const page = parsePage(query.page);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Demandes reçues</h1>
      <TabLinks path={PATH} tabs={TABS} current={tab} />
      {tab === "dossiers" && <Applications token={token} page={page} />}
      {tab === "reservations" && <Bookings token={token} page={page} />}
      {tab === "arrivee" && <ArrivalCheck />}
    </main>
  );
}
