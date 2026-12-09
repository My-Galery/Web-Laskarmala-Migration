import type { Metadata } from "next";
import Link from "next/link";
import { ArrowRight } from "lucide-react";
import PageHeader from "@/components/PageHeader";
import MaknaLogo from "@/components/MaknaLogo";
import { buildMetadata } from "@/lib/seo";
import { SITE } from "@/lib/site";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: "Tentang Kami", path: "/tentang",
    description: `Sejarah, visi dan misi, makna logo, serta pangkalan ${SITE.fullName}.`,
    keywords: ["sejarah ambalan", "visi misi pramuka", "makna logo", "arti logo ambalan", "pangkalan sekolah"],
  });
}

export default function Tentang() {
  return (
    <>
      <PageHeader title="Tentang kami" lead="Ambalan tempat penegak belajar memimpin, mengabdi, dan berpetualang bersama." />
      <div className="container-page mt-12 grid gap-14">
        <section aria-labelledby="sejarah" className="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
          <h2 id="sejarah" className="text-2xl font-bold">Sejarah ambalan</h2>
          <p className="leading-8 text-ink-soft">
            Ambalan di Pangkalan SMKN 49 Jakarta dirintis sejak sekolah masih bernama SMEA 31 Jakarta melalui berdirinya Ambalan Tisa Marzuela sebagai pelopor nilai kedisiplinan, kepemimpinan, dan pengabdian. Pada tahun 2023, organisasi berkembang dengan membentuk Ambalan Pattimura (Putra) dan Ambalan Christina Martha Tiahahu (Putri) sebagai simbol keberanian serta keteguhan kaum muda. Seiring perkembangan sekolah, identitas Ambalan kembali disempurnakan dengan menetapkan tokoh maritim dari satu era kejayaan bahari yang sama, yaitu Ambalan Sultan Iskandar Muda (Putra) dan Ambalan Laksamana Malahayati (Putri), guna memperkuat jati diri organisasi tanpa meninggalkan tradisi dan nilai luhur para pendiri.
          </p>
        </section>

        <section aria-labelledby="visimisi" className="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
          <h2 id="visimisi" className="text-2xl font-bold">Visi dan misi</h2>
          <div className="space-y-5 leading-8">
            <p><strong>Visi.</strong> Menjadi wadah pembinaan Pramuka Penegak berlandaskan Tri Satya dan Dasa Dharma Pramuka untuk mencetak generasi muda yang visioner, tangguh, bermental penjelajah, unggul dalam kompetensi, serta harmonis dalam kolaborasi dengan tetap menjaga tradisi dan jati diri Ambalan.</p>
            <div>
              <p className="font-bold">Misi</p>
              <ul className="mt-2 list-disc space-y-2 pl-6 text-ink-soft">
                <li>Menanamkan karakter kepemimpinan, ketegasan, kedisiplinan, dan pemikiran yang visioner.</li>
                <li>Membangun mental tangguh, percaya diri, mandiri, serta daya lenting (resiliensi) dalam menghadapi tantangan.</li>
                <li>Mengembangkan penguasaan kompetensi keahlian dan inovasi yang adaptif terhadap perkembangan zaman.</li>
                <li>Mewujudkan sinergi, rasa saling menghormati, dan kolaborasi harmonis antara Ambalan Putra dan Putri.</li>
                <li>Melestarikan nilai-nilai luhur, kehormatan diri, pengabdian, serta adat istiadat warisan para pendiri Ambalan.</li>
              </ul>
            </div>
          </div>
        </section>

        <MaknaLogo />

        <section aria-labelledby="dewan" className="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
          <h2 id="dewan" className="text-2xl font-bold">Dewan ambalan</h2>
          <div>
            <p className="leading-8 text-ink-soft">Lihat susunan pengurus Dewan Ambalan beserta garis perintah dan koordinasinya.</p>
            <Link href="/dewan" className="mt-4 inline-flex items-center gap-1.5 font-semibold text-brand-deep underline-offset-4 hover:underline">
              Lihat struktur pengurus <ArrowRight size={16} aria-hidden />
            </Link>
          </div>
        </section>

        <section aria-labelledby="pangkalan" className="rounded-2xl bg-brand-tint p-8">
          <h2 id="pangkalan" className="text-2xl font-bold">Pangkalan SMK Negeri 49 Jakarta</h2>
          <p className="mt-3 max-w-2xl leading-8 text-ink-soft">
            {SITE.fullName}. Nomor gugus depan: 04.417 - 04.418. Kwartir ranting: Cilincing.
          </p>
        </section>
      </div>
    </>
  );
}
