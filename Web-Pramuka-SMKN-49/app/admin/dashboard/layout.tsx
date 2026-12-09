import { requireAdmin } from "@/lib/auth";
import Shell from "@/components/admin/Shell";

export const dynamic = "force-dynamic";

export default async function DashboardLayout({ children }: { children: React.ReactNode }) {
  const me = await requireAdmin();
  return <Shell username={me.username} role={me.role}>{children}</Shell>;
}
