import { redirect } from "next/navigation";
import { hasSession } from "@/lib/auth";
import LoginClient from "./LoginClient";

export const dynamic = "force-dynamic";

export default async function AdminLogin() {
  if (await hasSession()) redirect("/admin/dashboard");
  return <LoginClient />;
}
