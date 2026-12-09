import { notFound } from "next/navigation";
import { db } from "@/lib/supabase";
import { blocksToText } from "@/lib/admin-utils";
import { BeritaForm } from "@/components/admin/Forms";
import { PageHead } from "@/components/admin/ui";

export default async function EditBerita({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[0-9a-f-]{36}$/i.test(id)) notFound();
  const { data: r } = await db().from("berita").select("*").eq("id", id).maybeSingle();
  if (!r) notFound();
  return (
    <>
      <PageHead title="Edit berita" desc="Alamat (URL) berita tidak berubah walau judul diedit." />
      <BeritaForm initial={{
        id: r.id, title: r.title, excerpt: r.excerpt, category: r.category, date: r.date, author: r.author,
        tags: (r.tags ?? []).join(", "), body: blocksToText(r.content),
      }} />
    </>
  );
}
