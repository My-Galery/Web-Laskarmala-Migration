import { db } from "@/lib/supabase";
import { DataTable } from "@/components/admin/Lists";
import { Banner, PageHead } from "@/components/admin/ui";
import { formatDate } from "@/lib/utils";

export default async function BeritaAdmin({ searchParams }: { searchParams: Promise<{ saved?: string }> }) {
  const sp = await searchParams;
  const { data } = await db().from("berita").select("id,slug,title,category,date").order("date", { ascending: false });
  const rows = (data ?? []).map((r: { id: string; slug: string; title: string; category: string; date: string }) => ({
    id: r.id, title: r.title, badge: r.category, date: formatDate(r.date), viewHref: `/galeri/${r.slug}`,
  }));
  return (
    <>
      <PageHead title="Berita" desc="Tulis, ubah, dan hapus warta kegiatan." action={{ href: "/admin/dashboard/berita/baru", label: "Tulis berita" }} />
      {sp.saved && <Banner>Perubahan disimpan.</Banner>}
      <DataTable rows={rows} table="berita" editBase="/admin/dashboard/berita" />
    </>
  );
}
