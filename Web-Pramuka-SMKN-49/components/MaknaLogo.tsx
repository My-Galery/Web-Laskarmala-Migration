import Image from "next/image";
import { LOGO_INFO } from "@/lib/logo-data";

/* Bagian "Makna logo" di halaman Tentang Kami. Isi teksnya diatur di lib/logo-data.ts. */
export default function MaknaLogo() {
  const unsur = LOGO_INFO.unsur.filter((u) => u.makna.trim());
  const warna = LOGO_INFO.warna.filter((w) => w.makna.trim());

  return (
    <section aria-labelledby="makna-logo" className="grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
      <figure className="self-start lg:sticky lg:top-32">
        <div className="rounded-3xl bg-brand-tint p-6 sm:p-10">
          <Image src={LOGO_INFO.gambar} alt={LOGO_INFO.alt} width={720} height={720} sizes="(min-width: 1024px) 40vw, 90vw"
            className="mx-auto h-auto w-full max-w-sm" />
        </div>
        <figcaption className="mt-3 text-center text-sm text-ink-soft">{LOGO_INFO.keterangan}</figcaption>
      </figure>

      <div>
        <h2 id="makna-logo" className="text-2xl font-bold">Makna logo</h2>
        <p className="mt-3 max-w-2xl leading-8 text-ink-soft">{LOGO_INFO.pengantar}</p>

        {unsur.length > 0 && (
          <>
            <h3 className="mt-10 text-lg font-bold">Makna unsur gambar</h3>
            <ol className="mt-4 divide-y divide-ink/10 border-y border-ink/10">
              {unsur.map((u, i) => (
                <li key={u.nama} className="flex gap-4 py-4">
                  <span aria-hidden className="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-tint text-sm font-bold text-brand-deep">{i + 1}</span>
                  <div className="min-w-0">
                    <p className="font-semibold">{u.nama}</p>
                    <p className="mt-1 leading-7 text-ink-soft">{u.makna}</p>
                  </div>
                </li>
              ))}
            </ol>
          </>
        )}

        {warna.length > 0 && (
          <>
            <h3 className="mt-10 text-lg font-bold">Makna warna</h3>
            <ul className="mt-4 grid gap-4 sm:grid-cols-2">
              {warna.map((w) => (
                <li key={w.nama} className="flex gap-4 rounded-2xl border border-ink/10 p-4">
                  <span aria-hidden className="h-12 w-12 shrink-0 rounded-full border border-ink/15" style={{ background: w.hex }} />
                  <div className="min-w-0">
                    <p className="font-semibold">{w.nama} <span className="ml-1 font-mono text-xs font-normal text-ink-soft">{w.hex}</span></p>
                    <p className="mt-1 text-sm leading-6 text-ink-soft">{w.makna}</p>
                  </div>
                </li>
              ))}
            </ul>
          </>
        )}
      </div>
    </section>
  );
}
