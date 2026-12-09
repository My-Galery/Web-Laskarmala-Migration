import { redirect } from "next/navigation";
import { requireAdmin } from "@/lib/auth";
import { db } from "@/lib/supabase";
import { maskEmail } from "@/lib/admin-utils";
import { AdminForm } from "@/components/admin/Forms";
import { AdminList } from "@/components/admin/Lists";
import { Banner, PageHead } from "@/components/admin/ui";

export default async function Pengguna({ searchParams }: { searchParams: Promise<{ saved?: string }> }) {
  const me = await requireAdmin();
  if (me.role !== "owner") redirect("/admin/dashboard");
  const sp = await searchParams;
  const { data } = await db().from("admins").select("id,username,email,role").order("created_at");
  const admins = (data ?? []).map((a: { id: string; username: string; email: string; role: string }) => ({ ...a, email: maskEmail(a.email) }));
  return (
    <>
      <PageHead title="Admin" desc="Tambah admin baru. Token masuk dikirim ke alamat email yang didaftarkan di sini." />
      {sp.saved && <Banner>Admin ditambahkan.</Banner>}
      <AdminForm />
      <h2 className="mb-3 mt-10 font-bold">Daftar admin ({admins.length})</h2>
      <AdminList admins={admins} />
    </>
  );
}
