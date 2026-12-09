import type { Metadata } from "next";
import { MapPin, Mail, Instagram, Youtube, Facebook } from "lucide-react";
import PageHeader from "@/components/PageHeader";
import { buildMetadata } from "@/lib/seo";
import { SITE } from "@/lib/site";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: "Kontak", path: "/kontak",
    description: "Alamat sekretariat sanggar, peta lokasi, surel resmi, dan media sosial ambalan.",
    keywords: ["kontak ambalan", "alamat sanggar pramuka"],
  });
}

export default function Kontak() {
  return (
    <>
      <PageHeader title="Kontak" lead="Temui kami di sekretariat sanggar atau hubungi lewat kanal resmi berikut." />
      <div className="container-page mt-10 grid gap-8 lg:grid-cols-2">
        <div className="space-y-6">
          <div className="flex gap-4"><MapPin className="mt-1 shrink-0 text-brand-deep" aria-hidden />
            <div><p className="font-bold">SMK Negeri 49 Jakarta</p><p className="leading-7 text-ink-soft">{SITE.address}</p></div></div>
          <div className="flex gap-4"><Mail className="mt-1 shrink-0 text-brand-deep" aria-hidden />
            <div><p className="font-bold">Surel resmi</p>
              <a href={`mailto:${SITE.email}`} className="text-ink-soft underline hover:text-brand-deep">{SITE.email}</a></div></div>
          <div>
            <p className="font-bold">Media sosial</p>
            <ul className="mt-3 space-y-2">
              {[
                { h: SITE.social.instagram, i: Instagram, l: "Instagram" },
                { h: SITE.social.youtube, i: Youtube, l: "YouTube" },
                { h: SITE.social.facebook, i: Facebook, l: "Facebook" },
              ].map(({ h, i: Icon, l }) => (
                <li key={l}><a href={h} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 text-ink-soft hover:text-brand-deep"><Icon size={18} aria-hidden />{l}</a></li>
              ))}
            </ul>
          </div>
        </div>
        <div className="overflow-hidden rounded-2xl border border-slate-200">
          <iframe title="Peta lokasi sekretariat sanggar" src={SITE.mapEmbed} className="h-80 w-full lg:h-full lg:min-h-96" loading="lazy" referrerPolicy="no-referrer-when-downgrade" />
        </div>
      </div>
    </>
  );
}
