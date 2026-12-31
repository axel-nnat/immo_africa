import { ArrowUp, LockKeyhole, Mail, MapPin, Phone } from "lucide-react";
import Link from "next/link";
import { SiFacebook, SiInstagram, SiTiktok, SiWhatsapp } from "react-icons/si";
import { Logo } from "@/components/brand/Logo";
import { LAUNCH_MODE, whatsappLink } from "@/lib/launch";
import { defaultSiteSettings, type SiteSettings } from "@/lib/siteSettings";
import { CITIES } from "@/lib/listingOptions";

type Column = { title: string; links: readonly (readonly [string, string])[] };

const SEARCH_COLUMN: Column = {
  title: "Rechercher",
  links: [
    ["/recherche", "Toutes les annonces"],
    ["/recherche?usage_class=residential", "Logements"],
    ["/recherche?usage_class=business", "Locaux commerciaux"],
    ["/recherche?usage_class=event", "Salles de réception"],
  ],
};

const LAUNCH_COLUMNS: Column[] = [
  SEARCH_COLUMN,
  {
    title: "Propriétaires",
    links: [
      ["/proposer-un-bien", "Proposer mon bien"],
      ["/proposer-un-bien#etapes", "Comment ça marche"],
      ["/a-propos#contact", "Être rappelé"],
    ],
  },
  {
    title: "ImmoAfrica",
    links: [
      ["/a-propos", "Qui sommes-nous ?"],
      ["/#engagements", "Nos engagements"],
      ["/a-propos#contact", "Nous contacter"],
    ],
  },
];

const FULL_COLUMNS: Column[] = [
  SEARCH_COLUMN,
  {
    title: "Mon espace",
    links: [
      ["/mes-demandes", "Mes demandes"],
      ["/mon-bail", "Mon bail"],
      ["/profil", "Mon profil"],
    ],
  },
  {
    title: "Louer mon bien",
    links: [
      ["/publier", "Publier une annonce"],
      ["/mes-annonces", "Mes annonces"],
      ["/demandes-recues", "Demandes reçues"],
      ["/locations", "Locations"],
    ],
  },
];

const COLUMNS = LAUNCH_MODE ? LAUNCH_COLUMNS : FULL_COLUMNS;

/** Numéro lisible : +237 6 88 23 62 37. */
function formatPhone(phone: string): string {
  const local = phone.replace(/^\+237/, "");
  return `+237 ${local.slice(0, 1)} ${local.slice(1).replace(/(\d{2})(?=\d)/g, "$1 ")}`;
}

export function SiteFooter({ settings = defaultSiteSettings() }: { settings?: SiteSettings }) {
  const phone = settings.contact_phone;
  const whatsapp = settings.contact_whatsapp ? whatsappLink("Bonjour ImmoAfrica, j’ai une question.", settings.contact_whatsapp) : null;
  const socials = [
    { href: settings.facebook_url, label: "Facebook", Icon: SiFacebook },
    { href: settings.instagram_url, label: "Instagram", Icon: SiInstagram },
    { href: settings.tiktok_url, label: "TikTok", Icon: SiTiktok },
  ].filter((social): social is { href: string; label: string; Icon: typeof SiFacebook } => social.href !== null);
  const year = new Date().getFullYear();

  return (
    <footer className="mt-auto bg-forest-deep text-[15px] text-[#cfe0d9]">
      <div className="mx-auto grid max-w-[1160px] gap-10 px-4 pb-8 pt-12 sm:px-6 lg:grid-cols-[1.35fr_2fr] lg:gap-16 lg:pt-16">
        <div className="flex flex-col gap-5">
          <Link href="/" aria-label="ImmoAfrica, accueil" className="w-fit">
            <Logo tone="light" />
          </Link>
          <p className="max-w-[38ch] leading-relaxed">
            Logements, locaux commerciaux et salles de réception, vérifiés par notre équipe avant d’être publiés.
          </p>

          <ul aria-label="Villes" className="flex flex-wrap gap-2">
            {Object.keys(CITIES).map((city) => (
              <li key={city}>
                <Link
                  href={`/recherche?city=${encodeURIComponent(city)}`}
                  className="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-white/15 px-3 text-sm text-white transition-colors hover:border-white/40 hover:bg-white/5"
                >
                  <MapPin aria-hidden="true" size={14} className="text-[#e0a447]" />
                  {city}
                </Link>
              </li>
            ))}
          </ul>

          {(whatsapp || phone) && (
            <div className="flex flex-wrap items-center gap-3 pt-1">
              {whatsapp && (
                <a href={whatsapp} target="_blank" rel="noopener noreferrer" className="btn btn-whatsapp">
                  <SiWhatsapp aria-hidden="true" size={18} />
                  Écrire sur WhatsApp
                </a>
              )}
              {phone && (
                <a href={`tel:${phone}`} className="inline-flex min-h-11 items-center gap-2 font-semibold text-white hover:underline">
                  <Phone aria-hidden="true" size={17} className="text-[#e0a447]" />
                  {formatPhone(phone)}
                </a>
              )}
            </div>
          )}

          {(settings.contact_email || socials.length > 0) && (
            <div className="flex flex-wrap items-center gap-3">
              {settings.contact_email && (
                <a href={`mailto:${settings.contact_email}`} className="inline-flex min-h-11 items-center gap-2 text-white hover:underline">
                  <Mail aria-hidden="true" size={17} className="text-[#e0a447]" />
                  {settings.contact_email}
                </a>
              )}
              {socials.length > 0 && (
                <ul aria-label="Réseaux sociaux" className="flex items-center gap-2">
                  {socials.map(({ href, label, Icon }) => (
                    <li key={label}>
                      <a
                        href={href}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={`ImmoAfrica sur ${label}`}
                        className="grid h-10 w-10 place-items-center rounded-full border border-white/15 text-white transition-colors hover:border-white/40 hover:bg-white/5"
                      >
                        <Icon aria-hidden="true" size={17} />
                      </a>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          )}
        </div>

        <div className="grid grid-cols-2 gap-x-6 gap-y-8 sm:grid-cols-3">
          {COLUMNS.map((column) => (
            <nav key={column.title} aria-label={column.title} className="flex flex-col gap-1">
              <h2 className="pb-2 text-xs font-semibold uppercase tracking-[0.12em] text-white/60">{column.title}</h2>
              {column.links.map(([href, label]) => (
                <Link key={`${href}-${label}`} href={href} className="inline-flex min-h-9 w-fit items-center text-[15px] text-[#e3eee9] transition-colors hover:text-white">
                  {label}
                </Link>
              ))}
            </nav>
          ))}
        </div>
      </div>

      <div className="border-t border-white/10">
        <div className="mx-auto flex max-w-[1160px] flex-col gap-3 px-4 py-5 text-sm text-white/60 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <p>© {year} ImmoAfrica. Tous droits réservés.</p>
          <div className="flex flex-wrap items-center gap-x-5 gap-y-2">
            <span>
              Photos :{" "}
              <a href="https://unsplash.com" target="_blank" rel="noopener noreferrer" className="underline-offset-4 hover:text-white hover:underline">
                Unsplash
              </a>
            </span>
            <Link href="/admin/connexion" rel="nofollow" className="inline-flex items-center gap-1.5 hover:text-white">
              <LockKeyhole aria-hidden="true" size={14} />
              Espace équipe
            </Link>
            <a href="#" className="inline-flex items-center gap-1.5 hover:text-white">
              <ArrowUp aria-hidden="true" size={15} />
              Haut de page
            </a>
          </div>
        </div>
      </div>
    </footer>
  );
}
