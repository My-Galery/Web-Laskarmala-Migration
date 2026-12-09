import { notFound } from "next/navigation";
import { db } from "@/lib/supabase";
import { HackForm } from "@/components/admin/Forms";
import { PageHead } from "@/components/admin/ui";

export default async function EditHack({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[0-9a-f-]{36}$/i.test(id)) notFound();
  const { data: r } = await db().from("hacks").select("*").eq("id", id).maybeSingle();
  if (!r) notFound();
  return (
    <>
      <PageHead title="Edit hack" desc="Alamat (URL) hack tidak berubah walau judul diedit." />
      <HackForm initial={{
        id: r.id, title: r.title, category: r.category, summary: r.summary,
        keywords: (r.keywords ?? []).join(", "), steps: (r.steps ?? []).join("\n"), quick: r.quick,
      }} />
    </>
  );
}
