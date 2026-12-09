import Link from "next/link";
import { BarChart3, Images, Lightbulb, Newspaper, Users, type LucideIcon } from "lucide-react";
import { db } from "@/lib/supabase";
import { requireAdmin } from "@/lib/auth";
import { Card, PageHead } from "@/components/admin/ui";
import { formatDate } from "@/lib/utils";
import DewanAmbalan from "@/components/DewanAmbalan";

async function count(table: string) {
  const { count } = await db().from(table).select("id", { count: "exact", head: true });
  return count ?? 0;
}

export default async function Ringkasan() {
  const me = await requireAdmin();
  const [nBerita, nHacks, nGaleri, nAdmin, recent] = await Promise.all([
    count("berita"), count("hacks"), count("galeri"), count("admins"),
    db().from("berita").select("id,title,date").order("created_at", { ascending: false }).limit(5),
  ]);
  const stats: { label: string; value: number; href: string; icon: LucideIcon }[] = [
    { label: "Berita", value: nBerita, href: "/admin/dashboard/berita", icon: Newspaper },
    { label: "Hacks", value: nHacks, href: "/admin/dashboard/hacks", icon: Lightbulb },
    { label: "Dokumentasi", value: nGaleri, href: "/admin/dashboard/galeri", icon: Images },
    ...(me.role === "owner" ? [{ label: "Admin", value: nAdmin, href: "/admin/dashboard/pengguna", icon: Users }] : []),
  ];

  return (
    <>
      <PageHead title={`Halo, ${me.username}`} desc="Ringkasan konten situs ambalan." />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {stats.map(({ label, value, href, icon: Icon }) => (
          <Link key={label} href={href} className="rounded-2xl border border-slate-200 bg-white p-5 transition-colors hover:border-brand">
            <Icon size={20} className="text-brand-deep" aria-hidden />
            <p className="mt-3 text-3xl font-extrabold">{value}</p>
            <p className="text-sm text-ink-soft">{label}</p>
          </Link>
        ))}
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-[2fr_1fr]">
        <Card>
          <p className="font-bold">Berita terbaru</p>
          {(recent.data ?? []).length === 0 ? <p className="mt-3 text-sm text-ink-soft">Belum ada berita. Mulai dengan menulis berita pertama.</p> : (
            <ul className="mt-3 divide-y divide-slate-100">
              {(recent.data ?? []).map((b: { id: string; title: string; date: string }) => (
                <li key={b.id}><Link href={`/admin/dashboard/berita/${b.id}`} className="flex justify-between gap-4 py-2.5 text-sm hover:text-brand-deep"><span className="truncate font-semibold">{b.title}</span><span className="shrink-0 text-ink-soft">{formatDate(b.date)}</span></Link></li>
              ))}
            </ul>
          )}
        </Card>
        <Card>
          <p className="font-bold">Pintasan</p>
          <div className="mt-3 flex flex-col gap-2">
            <Link href="/admin/dashboard/berita/baru" className="btn btn-soft justify-start">Tulis berita</Link>
            <Link href="/admin/dashboard/hacks/baru" className="btn btn-soft justify-start">Tambah hack</Link>
            <Link href="/admin/dashboard/galeri/baru" className="btn btn-soft justify-start">Unggah dokumentasi</Link>
            <Link href="/admin/dashboard/analitik" className="btn btn-soft justify-start"><BarChart3 size={16} />Lihat analitik</Link>
          </div>
        </Card>
      </div>
    </>
  );
}
