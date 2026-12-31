"use client";

import {
  ArrowDownRight,
  ArrowUpRight,
  Eye,
  Inbox,
  type LucideIcon,
  Monitor,
  MousePointerClick,
  Phone,
  Smartphone,
  Tablet,
  Users,
} from "lucide-react";
import Link from "next/link";
import { useEffect, useState } from "react";
import { SiWhatsapp } from "react-icons/si";
import { Notice } from "@/components/primitives";
import { getSiteStats, type DailyStat, type SiteStats } from "@/lib/api/adminPanel";

const PERIODS = [
  { days: 7, label: "7 jours" },
  { days: 30, label: "30 jours" },
  { days: 90, label: "90 jours" },
] as const;

const NUMBER = new Intl.NumberFormat("fr-FR");
const DAY_SHORT = new Intl.DateTimeFormat("fr-FR", { day: "numeric", month: "short", timeZone: "UTC" });
const DAY_LONG = new Intl.DateTimeFormat("fr-FR", { weekday: "long", day: "numeric", month: "long", timeZone: "UTC" });

const PAGE_NAMES: Record<string, string> = {
  "/": "Accueil",
  "/recherche": "Recherche",
  "/proposer-un-bien": "Proposer mon bien",
  "/a-propos": "Qui sommes-nous ?",
  "/connexion": "Nous contacter",
};

const SOURCE_NAMES: Record<string, string> = {
  "google.com": "Google",
  "facebook.com": "Facebook",
  "instagram.com": "Instagram",
  "tiktok.com": "TikTok",
  "t.co": "X (Twitter)",
  "x.com": "X (Twitter)",
  "bing.com": "Bing",
  "youtube.com": "YouTube",
  "linkedin.com": "LinkedIn",
  whatsapp: "WhatsApp",
  facebook: "Facebook",
  instagram: "Instagram",
  tiktok: "TikTok",
  google: "Google",
};

const DEVICES: Record<string, { label: string; Icon: LucideIcon }> = {
  mobile: { label: "Téléphone", Icon: Smartphone },
  desktop: { label: "Ordinateur", Icon: Monitor },
  tablet: { label: "Tablette", Icon: Tablet },
};

const CLICK_KINDS: Record<string, string> = {
  whatsapp: "WhatsApp",
  phone: "Appel",
  email: "Email",
  internal: "Page du site",
  external: "Autre site",
};

function dayDate(day: string): Date {
  return new Date(`${day}T00:00:00Z`);
}

export function pageName(path: string, title: string | null): string {
  if (PAGE_NAMES[path]) return PAGE_NAMES[path];
  const listing = /^\/annonce\/(\d+)$/.exec(path);
  if (listing) return title ? `Annonce : ${title}` : `Annonce n° ${listing[1]}`;
  return path;
}

export function sourceName(source: string | null): string {
  if (!source) return "Lien direct ou application (WhatsApp…)";
  return SOURCE_NAMES[source] ?? source;
}

/** Évolution par rapport à la période précédente, en pourcentage arrondi. */
export function trend(current: number, previous: number): number | null {
  if (previous === 0) return null;
  return Math.round(((current - previous) / previous) * 100);
}

function Tile({ Icon, label, value, children }: { Icon: LucideIcon | typeof SiWhatsapp; label: string; value: number; children?: React.ReactNode }) {
  return (
    <div className="card flex flex-col gap-2 p-5">
      <span className="inline-flex items-center gap-2 text-sm font-medium text-ink-soft">
        <Icon aria-hidden="true" size={16} />
        {label}
      </span>
      <strong className="font-serif text-[32px] leading-none tracking-tight">{NUMBER.format(value)}</strong>
      {children}
    </div>
  );
}

function VisitorsChart({ daily }: { daily: DailyStat[] }) {
  const [active, setActive] = useState<number | null>(null);
  const max = Math.max(1, ...daily.map((item) => item.visitors));
  const shown = active === null ? null : daily[active];
  // Quelques repères de date sous le graphique, pas un par barre.
  const tickEvery = Math.ceil(daily.length / 6);

  return (
    <section className="card flex flex-col gap-4 p-5 sm:p-6" aria-labelledby="visiteurs-par-jour">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="visiteurs-par-jour" className="font-serif text-xl font-semibold">
          Visiteurs par jour
        </h2>
        <p className="min-h-6 text-sm text-ink-soft" aria-live="polite">
          {shown ? (
            <>
              <span className="font-semibold text-ink">{DAY_LONG.format(dayDate(shown.day))}</span> · {NUMBER.format(shown.visitors)} visiteur
              {shown.visitors > 1 ? "s" : ""} · {NUMBER.format(shown.views)} page{shown.views > 1 ? "s" : ""} vue{shown.views > 1 ? "s" : ""} ·{" "}
              {NUMBER.format(shown.contacts)} contact{shown.contacts > 1 ? "s" : ""}
            </>
          ) : (
            "Touchez ou survolez une barre pour le détail."
          )}
        </p>
      </div>

      <div className="relative">
        <div className="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between border-t border-dashed border-hairline">
          <span className="-translate-y-full pb-1 text-xs text-ink-muted">{NUMBER.format(max)}</span>
        </div>
        <div className="flex h-48 items-end gap-[2px] border-b border-hairline pt-2" onMouseLeave={() => setActive(null)}>
          {daily.map((item, index) => (
            <button
              key={item.day}
              type="button"
              aria-label={`${DAY_LONG.format(dayDate(item.day))} : ${item.visitors} visiteurs`}
              onMouseEnter={() => setActive(index)}
              onFocus={() => setActive(index)}
              onClick={() => setActive(index)}
              className="group flex h-full min-w-0 flex-1 items-end"
            >
              <span
                className={`block w-full rounded-t-[4px] transition-colors ${
                  active === index ? "bg-forest-deep" : "bg-forest group-hover:bg-forest-deep"
                } ${item.visitors === 0 ? "opacity-20" : ""}`}
                style={{ height: `${Math.max((item.visitors / max) * 100, item.visitors === 0 ? 1.5 : 3)}%` }}
              />
            </button>
          ))}
        </div>
        <div className="mt-1.5 flex gap-[2px]">
          {daily.map((item, index) => (
            <span key={item.day} className="min-w-0 flex-1 overflow-visible whitespace-nowrap text-xs text-ink-muted">
              {index % tickEvery === 0 ? DAY_SHORT.format(dayDate(item.day)) : ""}
            </span>
          ))}
        </div>
      </div>

      <details className="text-sm">
        <summary className="cursor-pointer font-medium text-forest">Voir les chiffres en tableau</summary>
        <div className="mt-3 max-h-72 overflow-auto">
          <table className="w-full text-left">
            <thead className="sticky top-0 bg-surface text-ink-soft">
              <tr>
                <th className="py-1.5 pr-3 font-medium">Jour</th>
                <th className="py-1.5 pr-3 text-right font-medium">Visiteurs</th>
                <th className="py-1.5 pr-3 text-right font-medium">Pages vues</th>
                <th className="py-1.5 text-right font-medium">Contacts</th>
              </tr>
            </thead>
            <tbody>
              {[...daily].reverse().map((item) => (
                <tr key={item.day} className="border-t border-hairline">
                  <td className="py-1.5 pr-3">{DAY_LONG.format(dayDate(item.day))}</td>
                  <td className="py-1.5 pr-3 text-right tabular-nums">{item.visitors}</td>
                  <td className="py-1.5 pr-3 text-right tabular-nums">{item.views}</td>
                  <td className="py-1.5 text-right tabular-nums">{item.contacts}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </details>
    </section>
  );
}

/** Liste classée, avec une barre proportionnelle derrière chaque ligne. */
function RankedList({
  title,
  empty,
  rows,
  unit,
}: {
  title: string;
  empty: string;
  rows: { key: string; label: React.ReactNode; hint?: string; value: number; href?: string }[];
  unit: string;
}) {
  const max = Math.max(1, ...rows.map((row) => row.value));
  return (
    <section className="card flex flex-col gap-3 p-5 sm:p-6">
      <div className="flex items-baseline justify-between gap-2">
        <h2 className="font-serif text-xl font-semibold">{title}</h2>
        <span className="text-xs text-ink-muted">{unit}</span>
      </div>
      {rows.length === 0 ? (
        <p className="text-ink-soft">{empty}</p>
      ) : (
        <ol className="flex flex-col gap-1.5">
          {rows.map((row) => (
            <li key={row.key} className="relative overflow-hidden rounded-[8px]">
              <span aria-hidden="true" className="absolute inset-y-0 left-0 rounded-[8px] bg-forest-tint" style={{ width: `${(row.value / max) * 100}%` }} />
              <span className="relative flex items-center justify-between gap-3 px-3 py-2">
                <span className="flex min-w-0 flex-col">
                  {row.href ? (
                    <Link href={row.href} className="truncate font-medium hover:underline">
                      {row.label}
                    </Link>
                  ) : (
                    <span className="truncate font-medium">{row.label}</span>
                  )}
                  {row.hint && <span className="truncate text-xs text-ink-soft">{row.hint}</span>}
                </span>
                <span className="shrink-0 font-semibold tabular-nums">{NUMBER.format(row.value)}</span>
              </span>
            </li>
          ))}
        </ol>
      )}
    </section>
  );
}

export function StatsDashboard() {
  const [days, setDays] = useState<number>(30);
  const [stats, setStats] = useState<SiteStats | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    getSiteStats(days)
      .then((result) => {
        if (!active) return;
        setError(null);
        setStats(result);
      })
      .catch((cause: unknown) => {
        if (active) setError(cause instanceof Error ? cause.message : "Chargement impossible.");
      });
    return () => {
      active = false;
    };
  }, [days]);

  const evolution = stats ? trend(stats.totals.visitors, stats.totals.previous_visitors) : null;

  return (
    <div className="flex flex-col gap-6">
      <div role="group" aria-label="Période" className="flex flex-wrap gap-2">
        {PERIODS.map((period) => (
          <button
            key={period.days}
            type="button"
            aria-pressed={days === period.days}
            onClick={() => setDays(period.days)}
            className={`btn ${days === period.days ? "btn-primary" : "btn-secondary"}`}
          >
            {period.label}
          </button>
        ))}
      </div>

      {error && <Notice tone="error">{error}</Notice>}
      {!stats && !error && <p className="text-ink-soft">Chargement des statistiques…</p>}

      {stats && (
        <>
          <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
            <Tile Icon={Users} label="Visiteurs" value={stats.totals.visitors}>
              {evolution !== null && (
                <span className={`inline-flex items-center gap-1 text-sm font-medium ${evolution >= 0 ? "text-forest" : "text-terracotta"}`}>
                  {evolution >= 0 ? <ArrowUpRight aria-hidden="true" size={15} /> : <ArrowDownRight aria-hidden="true" size={15} />}
                  {evolution > 0 ? "+" : ""}
                  {evolution} % par rapport aux {stats.days} jours d’avant
                </span>
              )}
            </Tile>
            <Tile Icon={Users} label="Aujourd’hui" value={stats.totals.today_visitors} />
            <Tile Icon={Eye} label="Pages vues" value={stats.totals.views} />
            <Tile Icon={SiWhatsapp} label="Clics WhatsApp" value={stats.totals.whatsapp_clicks} />
            <Tile Icon={Phone} label="Appels" value={stats.totals.phone_clicks} />
            <Tile Icon={Inbox} label="Demandes de rappel" value={stats.totals.contact_requests}>
              <Link href="/admin/contacts" className="link text-sm">
                Voir les demandes
              </Link>
            </Tile>
          </div>

          <VisitorsChart daily={stats.daily} />

          <div className="grid gap-4 lg:grid-cols-2">
            <RankedList
              title="Pages les plus vues"
              unit="pages vues"
              empty="Aucune visite sur cette période."
              rows={stats.pages.map((page) => ({
                key: page.path,
                label: pageName(page.path, page.title),
                hint: `${NUMBER.format(page.visitors)} visiteur${page.visitors > 1 ? "s" : ""}`,
                value: page.views,
                href: page.path,
              }))}
            />
            <RankedList
              title="Liens les plus cliqués"
              unit="clics"
              empty="Aucun clic sur cette période."
              rows={stats.clicks.map((click, index) => ({
                key: `${click.kind}-${click.target}-${click.label}-${index}`,
                label: (
                  <span className="inline-flex items-center gap-1.5">
                    <MousePointerClick aria-hidden="true" size={14} className="shrink-0 text-ink-soft" />
                    {click.label ?? "Lien"}
                  </span>
                ),
                hint: [CLICK_KINDS[click.kind ?? ""] ?? "Lien", click.kind === "internal" || click.kind === "external" ? click.target : null]
                  .filter(Boolean)
                  .join(" · "),
                value: click.clicks,
              }))}
            />
            <RankedList
              title="D’où viennent les visiteurs"
              unit="visiteurs"
              empty="Aucune visite sur cette période."
              rows={stats.sources.map((source) => ({ key: source.name ?? "direct", label: sourceName(source.name), value: source.visitors }))}
            />
            <RankedList
              title="Appareils"
              unit="visiteurs"
              empty="Aucune visite sur cette période."
              rows={stats.devices.map((device) => {
                const known = DEVICES[device.name ?? ""];
                return {
                  key: device.name ?? "autre",
                  label: known ? (
                    <span className="inline-flex items-center gap-1.5">
                      <known.Icon aria-hidden="true" size={15} />
                      {known.label}
                    </span>
                  ) : (
                    "Autre"
                  ),
                  value: device.visitors,
                };
              })}
            />
          </div>

          <p className="text-sm text-ink-soft">
            Statistiques anonymes : ni cookie, ni adresse IP enregistrée. Un visiteur est compté une fois par jour. Les visites de l’équipe
            connectée ne sont pas comptées. Pour savoir d’où viennent vos visiteurs, ajoutez par exemple <code>?utm_source=facebook</code> au lien
            que vous partagez.
          </p>
        </>
      )}
    </div>
  );
}
