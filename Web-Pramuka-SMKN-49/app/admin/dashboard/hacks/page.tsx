import { db } from "@/lib/supabase";
import { DataTable } from "@/components/admin/Lists";
import { Banner, PageHead } from "@/components/admin/ui";
import { HACK_CATEGORIES } from "@/lib/hacks-data";

export default async function HacksAdmin({ searchParams }: { searchParams: Promise<{ saved?: string }> }) {
  const sp = await searchParams;
  const { data } = await db().from("hacks").select("id,slug,title,category").order("created_at", { ascending: false });
  const rows = (data ?? []).map((r: { id: string; slug: string; title: string; category: string }) => ({
    id: r.id, title: r.title, badge: HACK_CATEGORIES.find((c) => c.id === r.category)?.label ?? r.category, viewHref: `/hacks#${r.slug}`,
  }));
  return (
    <>
      <PageHead title="Hacks Kepramukaan" desc="Kelola trik dan jembatan keledai." action={{ href: "/admin/dashboard/hacks/baru", label: "Tambah hack" }} />
      {sp.saved && <Banner>Perubahan disimpan.</Banner>}
      <DataTable rows={rows} table="hacks" editBase="/admin/dashboard/hacks" />
    </>
  );
}
