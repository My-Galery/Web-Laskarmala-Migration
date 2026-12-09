import type { Metadata, Viewport } from "next";
import { Plus_Jakarta_Sans } from "next/font/google";
import "./globals.css";
import "./animasi.css";
import "./intro.css";
import "./interaktif.css";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import JsonLd from "@/components/JsonLd";
import Analytics from "@/components/Analytics";
import HideOnAdmin from "@/components/HideOnAdmin";
import IntroSinematik from "@/components/IntroSinematik";
import NavigationLoader from "@/components/NavigationLoader";
import Interaktif from "@/components/Interaktif";
import { MASTER_MEDIA } from "@/lib/media";
import { SITE } from "@/lib/site";

const jakarta = Plus_Jakarta_Sans({ subsets: ["latin"], variable: "--font-jakarta", display: "swap" });

export const viewport: Viewport = { themeColor: "#6ABCE2", width: "device-width", initialScale: 1 };

export const metadata: Metadata = {
  metadataBase: new URL(SITE.url),
  title: { default: `${SITE.name} | ${SITE.tagline}`, template: `%s | ${SITE.name}` },
  description: SITE.description,
  keywords: ["pramuka", "ambalan", "kepramukaan", "hacks pramuka", "sandi morse", "semaphore", "SKU", "tali temali"],
    verification: {
    google: "googled9ed2345b0fe77a6",   // ← tambahkan baris ini
  },
  openGraph: { siteName: SITE.name, locale: "id_ID", type: "website" },
  icons: {
    icon: [
      { url: MASTER_MEDIA.favicon, sizes: "any" },
      { url: MASTER_MEDIA.icon, type: "image/png" },
    ],
    apple: MASTER_MEDIA.appleIcon,
  },
  robots: { index: true, follow: true },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="id" className={jakarta.variable} suppressHydrationWarning>
      <body className="font-sans">
        {/* Layar pembuka: sekali per sesi tab, tidak untuk /admin. Tambahkan ?intro di alamat untuk memaksa tampil (berguna saat menguji). Dijalankan sebelum halaman tampil agar tidak berkedip. */}
        <script dangerouslySetInnerHTML={{ __html: `try{var d=document.documentElement,f=/[?&]intro(=|&|$)/.test(location.search);if(!f&&(sessionStorage.getItem("intro")||location.pathname.indexOf("/admin")===0)){d.dataset.intro="skip"}else{sessionStorage.setItem("intro","1")}}catch(e){}` }} />
        <IntroSinematik />
        <noscript><style>{".cine{display:none!important}"}</style></noscript>
        <NavigationLoader />
        <Interaktif />
        <JsonLd data={{ "@context": "https://schema.org", "@type": "Organization", name: SITE.fullName, url: SITE.url, email: SITE.email, address: SITE.address, sameAs: Object.values(SITE.social) }} />
        <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lewati ke konten</a>
        <Analytics />
        <HideOnAdmin><Navbar /></HideOnAdmin>
        <main id="konten">{children}</main>
        <HideOnAdmin><Footer /></HideOnAdmin>
      </body>
    </html>
  );
}
