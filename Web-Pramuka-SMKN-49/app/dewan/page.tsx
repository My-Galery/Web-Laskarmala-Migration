import type { Metadata } from "next";
import PageHeader from "@/components/PageHeader";
import DewanAmbalan from "@/components/DewanAmbalan";
import { buildMetadata } from "@/lib/seo";
import { SITE } from "@/lib/site";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: "Dewan Ambalan", path: "/dewan",
    description: `Susunan pengurus Dewan Ambalan ${SITE.fullName}: Pemangku Adat, Pradana, Wakil Pradana, Kerani, HPD, Juru Uang, dan Ketua Komisi.`,
    keywords: ["dewan ambalan", "pengurus ambalan", "struktur organisasi pramuka", "pradana", "pemangku adat"],
  });
}

export default function DewanPage() {
  return (
    <>
      <PageHeader title="Pengurus ambalan" lead="Susunan Dewan Ambalan beserta garis perintah dan koordinasi antarjabatan." />
      <div className="container-page mt-12 pb-6">
        <DewanAmbalan />
      </div>
    </>
  );
}
