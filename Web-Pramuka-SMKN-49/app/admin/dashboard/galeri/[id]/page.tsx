import { notFound } from "next/navigation";
import { db } from "@/lib/supabase";
import { GaleriForm } from "@/components/admin/Forms";
import { PageHead } from "@/components/admin/ui";

export default async function EditGaleri({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  if (!/^[0-9a-f-]{36}$/i.test(id)) notFound();
  const { data: r } = await db().from("galeri").select("id,title,type,url").eq("id", id).maybeSingle();
  if (!r) notFound();
  return (<><PageHead title="Edit dokumentasi" /><GaleriForm initial={{ id: r.id, title: r.title, type: r.type, url: r.url }} /></>);
}
