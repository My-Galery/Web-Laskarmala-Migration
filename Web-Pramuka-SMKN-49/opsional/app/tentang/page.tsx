import type { Metadata } from "next";
import PageHeader from "@/components/PageHeader";
import { buildMetadata } from "@/lib/seo";
import { SITE } from "@/lib/site";
import DewanAmbalan from "@/components/DewanAmbalan";

export async function generateMetadata(): Promise<Metadata> {
  return buildMetadata({
    title: "Tentang Kami", path: "/tentang",
    description: `Sejarah, visi dan misi, dewan ambalan, serta pangkalan ${SITE.fullName}.`,
    keywords: ["sejarah ambalan", "visi misi pramuka", "pangkalan sekolah"],
  });
}

export default function Tentang() {
  return (
    <>
      <PageHeader title="Tentang kami" lead="Ambalan tempat penegak belajar memimpin, mengabdi, dan bertualang bersama." />
      <div className="container-page mt-12 grid gap-14">
        <section aria-labelledby="sejarah" className="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
          <h2 id="sejarah" className="text-2xl font-bold">Sejarah ambalan</h2>
          <p className="leading-8 text-ink-soft">
            Ambalan ini berdiri pada tahun [tahun berdiri] sebagai wadah kegiatan kepramukaan di sekolah. Tulis di sini nama pendiri, tonggak penting, dan nama ambalan putra serta putri beserta artinya.
          </p>
        </section>

        <section aria-labelledby="visimisi" className="grid gap-4 md:grid-cols-[1fr_2fr] md:gap-12">
          <h2 id="visimisi" className="text-2xl font-bold">Visi dan misi</h2>
          <div className="space-y-5 leading-8">
            <p><strong>Visi.</strong> Mewujudkan penegak yang berkarakter, terampil, dan peduli lingkungan.</p>
            <div>
              <p className="font-bold">Misi</p>
              <ul className="mt-2 list-disc space-y-2 pl-6 text-ink-soft">
                <li>Menyelenggarakan latihan rutin yang menyenangkan dan terukur.</li>
                <li>Membagikan pengetahuan kepramukaan secara terbuka lewat media ini.</li>
                <li>Menggerakkan bakti masyarakat dan pelestarian alam.</li>
              </ul>
            </div>
          </div>
        </section>

        <DewanAmbalan />

        <section aria-labelledby="pangkalan" className="rounded-2xl bg-brand-tint p-8">
          <h2 id="pangkalan" className="text-2xl font-bold">Pangkalan sekolah</h2>
          <p className="mt-3 max-w-2xl leading-8 text-ink-soft">
            {SITE.fullName}. Nomor gugus depan: [isi nomor]. Kwartir ranting: [isi nama kwartir].
          </p>
        </section>
      </div>
    </>
  );
}
