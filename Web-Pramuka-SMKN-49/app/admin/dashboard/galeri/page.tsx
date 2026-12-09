import Link from "next/link";
import { Lock, Pencil, Play } from "lucide-react";
import { db } from "@/lib/supabase";
import { MASTER_ASSETS } from "@/lib/media";
import { DeleteButton } from "@/components/admin/Lists";
import { Banner, PageHead } from "@/components/admin/ui";

type G = { id: string; title: string; type: string; url: string };

export default async function GaleriAdmin({ searchParams }: { searchParams: Promise<{ saved?: string }> }) {
  const sp = await searchParams;
  const { data } = await db().from("galeri").select("id,title,type,url").order("created_at", { ascending: false });
  const items = (data ?? []) as G[];
  return (
    <>
      <PageHead title="Dokumentasi" desc="Foto dan video kegiatan di halaman Galeri." action={{ href: "/admin/dashboard/galeri/baru", label: "Tambah dokumentasi" }} />
      {sp.saved && <Banner>Perubahan disimpan.</Banner>}
      <section aria-labelledby="galeri-admin-heading">
        <div className="mb-3 flex items-center justify-between gap-2">
          <h2 id="galeri-admin-heading" className="text-sm font-bold uppercase tracking-wider text-ink-soft">
            Unggahan Admin (Dapat Diganti &amp; Dihapus)
          </h2>
          <span className="rounded-full bg-brand-tint px-2.5 py-0.5 text-xs font-semibold text-brand-deep">
            {items.length} item
          </span>
        </div>
        {items.length === 0 ? (
          <p className="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-ink-soft">Belum ada dokumentasi yang diunggah dari admin.</p>
        ) : (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {items.map((g) => (
              <div key={g.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div className="relative h-40 bg-gradient-to-br from-brand-soft to-brand-tint">
                  {g.type === "foto"
                    // eslint-disable-next-line @next/next/no-img-element
                    ? <img src={g.url} alt={g.title} loading="lazy" className="h-full w-full object-cover" />
                    : <span className="absolute inset-0 grid place-items-center"><Play aria-hidden /></span>}
                  <span className="absolute left-2 top-2 rounded-full bg-white/90 px-2.5 py-0.5 text-[11px] font-semibold text-brand-deep shadow-sm">
                    Admin • Bisa diganti/dihapus
                  </span>
                </div>
                <div className="flex items-center justify-between gap-2 p-3">
                  <p className="min-w-0 truncate text-sm font-semibold">{g.title}</p>
                  <div className="flex shrink-0">
                    <Link href={`/admin/dashboard/galeri/${g.id}`} aria-label="Edit" title="Ganti / Edit" className="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-brand-tint hover:text-brand-deep"><Pencil size={16} /></Link>
                    <DeleteButton table="galeri" id={g.id} />
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>

      <section aria-labelledby="media-master-heading" className="mt-10">
        <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 id="media-master-heading" className="text-sm font-bold uppercase tracking-wider text-ink-soft">
              Media Master Bawaan (Permanen)
            </h2>
            <p className="text-xs text-ink-soft">
              Disimpan di <code className="rounded bg-slate-100 px-1 py-0.5">public/master/</code>. Bersifat permanen dan tidak dapat diganti atau dihapus dari panel admin.
            </p>
          </div>
          <span className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
            <Lock size={12} aria-hidden /> {MASTER_ASSETS.length} aset permanen
          </span>
        </div>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {MASTER_ASSETS.map((asset) => (
            <div key={asset.id} className="overflow-hidden rounded-2xl border border-slate-200 bg-slate-50/70">
              <div className="relative flex h-32 items-center justify-center bg-white p-4">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={asset.path} alt={asset.label} loading="lazy" className="max-h-full max-w-full object-contain" />
                <span className="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-slate-800/85 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                  <Lock size={11} aria-hidden /> Permanen
                </span>
              </div>
              <div className="border-t border-slate-200 p-3">
                <p className="truncate text-sm font-semibold">{asset.label}</p>
                <p className="mt-0.5 truncate text-xs text-ink-soft">{asset.note}</p>
                <p className="mt-1 truncate font-mono text-[11px] text-slate-500">{asset.path}</p>
              </div>
            </div>
          ))}
        </div>
      </section>
    </>
  );
}
