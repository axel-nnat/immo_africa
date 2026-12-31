import type { Metadata } from "next";
import { Fraunces, Inter, IBM_Plex_Mono } from "next/font/google";
import { OfflineStatus } from "@/components/OfflineStatus";
import { Analytics } from "@/components/layout/Analytics";
import { BackToTop } from "@/components/layout/BackToTop";
import { SessionProvider } from "@/components/layout/SessionProvider";
import { SiteFooter } from "@/components/layout/SiteFooter";
import { SiteHeader } from "@/components/layout/SiteHeader";
import { SiteSettingsProvider } from "@/components/layout/SiteSettingsProvider";
import { PUBLIC_API_BASE_URL } from "@/lib/api";
import { pageMetadata, SITE_DESCRIPTION, SITE_NAME } from "@/lib/seo";
import { getSiteSettings } from "@/lib/siteSettings.server";
import "./globals.css";

const fraunces = Fraunces({
  variable: "--font-fraunces",
  subsets: ["latin"],
  weight: ["500", "600"],
});

const inter = Inter({
  variable: "--font-inter",
  subsets: ["latin"],
});

const ibmPlexMono = IBM_Plex_Mono({
  variable: "--font-ibm-plex-mono",
  subsets: ["latin"],
  weight: ["400", "500", "600"],
});

export const metadata: Metadata = {
  // Adresse publique du site : sur Render, remplacée au démarrage comme NEXT_PUBLIC_API_BASE_URL.
  metadataBase: new URL(PUBLIC_API_BASE_URL),
  manifest: "/manifest.webmanifest",
  applicationName: SITE_NAME,
  ...pageMetadata({ title: "ImmoAfrica — Logements, locaux et salles vérifiés au Cameroun", description: SITE_DESCRIPTION, path: "/" }),
};

export const viewport = {
  themeColor: "#f7f4ed",
};

export default async function RootLayout({ children }: { children: React.ReactNode }) {
  const settings = await getSiteSettings();
  return (
    <html
      lang="fr"
      className={`${fraunces.variable} ${inter.variable} ${ibmPlexMono.variable} h-full antialiased`}
    >
      <body className="min-h-full flex flex-col bg-page font-sans text-ink">
        <SessionProvider>
          <SiteSettingsProvider value={settings}>
            <OfflineStatus />
            <Analytics />
            <SiteHeader />
            {children}
            <SiteFooter settings={settings} />
            <BackToTop />
          </SiteSettingsProvider>
        </SessionProvider>
      </body>
    </html>
  );
}
