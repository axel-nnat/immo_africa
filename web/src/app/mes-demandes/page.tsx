import type { Metadata } from "next";
import { MyApplications } from "@/components/applications/MyApplications";
import { MyBookings } from "@/components/bookings/MyBookings";
import { MyAlerts } from "@/components/search/MyAlerts";
import { Pagination, parsePage } from "@/components/Pagination";
import { parseTab, TabLinks } from "@/components/TabLinks";
import { Notice } from "@/components/primitives";
import { mapSeekerApplication } from "@/lib/api/applications";
import type { Booking } from "@/lib/api/bookings";
import type { SavedSearch } from "@/lib/savedSearch";
import { loadApplications } from "@/lib/session/applications";
import { loadData, loadList } from "@/lib/session/lists";
import { requireUser } from "@/lib/session/server";

export const metadata: Metadata = { title: "Mes demandes — ImmoAfrica" };

const PATH = "/mes-demandes";
const TABS = [
  ["dossiers", "Dossiers"],
  ["reservations", "Réservations"],
  ["alertes", "Alertes"],
] as const;

function Unavailable() {
  return <Notice tone="error">Cette liste ne s’affiche pas pour le moment. Rechargez la page dans quelques instants.</Notice>;
}

async function Applications({ token, page }: { token: string; page: number }) {
  const result = await loadApplications(token, page, mapSeekerApplication);
  if (!result) return <Unavailable />;
  return (
    <>
      <MyApplications applications={result.applications} />
      <Pagination path={PATH} page={page} lastPage={result.lastPage} />
    </>
  );
}

async function Bookings({ token, page }: { token: string; page: number }) {
  const result = await loadList<Booking>("/bookings", token, page);
  if (!result) return <Unavailable />;
  return (
    <>
      <MyBookings bookings={result.items} />
      <Pagination path={PATH} query="onglet=reservations&" page={page} lastPage={result.lastPage} />
    </>
  );
}

async function Alerts({ token }: { token: string }) {
  const searches = await loadData<SavedSearch[]>("/saved-searches", token);
  return searches ? <MyAlerts initial={searches} /> : <Unavailable />;
}

export default async function MyRequestsPage({
  searchParams,
}: {
  searchParams: Promise<{ page?: string | string[]; onglet?: string | string[] }>;
}) {
  const query = await searchParams;
  const tab = parseTab(query.onglet, TABS);
  const { token } = await requireUser(tab === TABS[0][0] ? PATH : `${PATH}?onglet=${tab}`, ["seeker"]);
  const page = parsePage(query.page);

  return (
    <main className="mx-auto flex w-full max-w-[1160px] flex-col gap-7 px-4 pb-18 pt-8 sm:px-6">
      <h1 className="title-page">Mes demandes</h1>
      <TabLinks path={PATH} tabs={TABS} current={tab} />
      {tab === "dossiers" && <Applications token={token} page={page} />}
      {tab === "reservations" && <Bookings token={token} page={page} />}
      {tab === "alertes" && <Alerts token={token} />}
    </main>
  );
}
