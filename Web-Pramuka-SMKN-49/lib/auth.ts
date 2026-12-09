import "server-only";
import { SignJWT, jwtVerify } from "jose";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { createHmac } from "crypto";
import { db } from "./supabase";

export const SESSION_COOKIE = "admin_session";
export const PENDING_COOKIE = "admin_pending";

function secret() {
  const s = process.env.AUTH_SECRET;
  if (!s || s.length < 32) throw new Error("AUTH_SECRET wajib diisi, minimal 32 karakter.");
  return s;
}

export const sign = (payload: Record<string, unknown>, ttl: string) =>
  new SignJWT(payload).setProtectedHeader({ alg: "HS256" }).setIssuedAt().setExpirationTime(ttl)
    .sign(new TextEncoder().encode(secret()));

export async function verify<T>(token?: string): Promise<T | null> {
  if (!token) return null;
  try { return (await jwtVerify(token, new TextEncoder().encode(secret()))).payload as T; } catch { return null; }
}

export const hashOtp = (code: string, challengeId: string) =>
  createHmac("sha256", secret()).update(`${challengeId}:${code}`).digest("hex");

export async function setCookie(name: string, value: string, maxAge: number) {
  (await cookies()).set(name, value, {
    httpOnly: true, secure: process.env.NODE_ENV === "production", sameSite: "strict", path: "/", maxAge,
  });
}

export type AdminRow = { id: string; username: string; role: string };

/** Dipanggil di setiap halaman dashboard dan setiap server action. Middleware saja tidak cukup. */
export async function requireAdmin(): Promise<AdminRow> {
  const s = await verify<{ aid?: string }>((await cookies()).get(SESSION_COOKIE)?.value);
  if (!s?.aid) redirect("/admin");
  const { data } = await db().from("admins").select("id,username,role").eq("id", s.aid).maybeSingle();
  if (!data) redirect("/admin");
  return data as AdminRow;
}

export async function hasSession(): Promise<boolean> {
  const s = await verify<{ aid?: string }>((await cookies()).get(SESSION_COOKIE)?.value);
  return !!s?.aid;
}
