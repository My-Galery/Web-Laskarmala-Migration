"use server";
import bcrypt from "bcryptjs";
import { randomInt, randomUUID, timingSafeEqual } from "crypto";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { db, isDbConfigured } from "@/lib/supabase";
import { PENDING_COOKIE, SESSION_COOKIE, hashOtp, setCookie, sign, verify } from "@/lib/auth";
import { sendOtpEmail } from "@/lib/email";
import { maskEmail } from "@/lib/admin-utils";

export type LoginState = { error?: string; step?: "otp"; email?: string; sentAt?: number };

const DUMMY_HASH = bcrypt.hashSync("kata-sandi-palsu", 10); // menyamakan waktu respons saat username tidak ada
const MAX_FAILS = 5, LOCK_MIN = 15, OTP_MIN = 5, OTP_MAX_TRIES = 5;

export async function loginAction(_: LoginState, fd: FormData): Promise<LoginState> {
  const username = String(fd.get("username") ?? "").trim().toLowerCase();
  const password = String(fd.get("password") ?? "");
  if (!username || !password) return { error: "Isi username dan password." };
  if (!isDbConfigured()) return { error: "Database belum dikonfigurasi. Lihat ADMIN-SETUP.md." };

  const { data: admin } = await db().from("admins").select("*").eq("username", username).maybeSingle();

  if (admin?.locked_until && new Date(admin.locked_until) > new Date())
    return { error: `Terlalu banyak percobaan. Coba lagi dalam ${LOCK_MIN} menit.` };

  const ok = await bcrypt.compare(password, admin?.password_hash ?? DUMMY_HASH);
  if (!admin || !ok) {
    if (admin) {
      const fails = (admin.failed_attempts ?? 0) + 1;
      await db().from("admins").update({
        failed_attempts: fails >= MAX_FAILS ? 0 : fails,
        locked_until: fails >= MAX_FAILS ? new Date(Date.now() + LOCK_MIN * 60_000).toISOString() : null,
      }).eq("id", admin.id);
    }
    return { error: "Username atau password salah." };
  }
  await db().from("admins").update({ failed_attempts: 0, locked_until: null }).eq("id", admin.id);

  // Buat token 6 digit, simpan hash-nya saja.
  const code = String(randomInt(100000, 1000000));
  const cid = randomUUID();
  await db().from("otp_challenges").delete().eq("admin_id", admin.id);
  const { error } = await db().from("otp_challenges").insert({
    id: cid, admin_id: admin.id, code_hash: hashOtp(code, cid),
    expires_at: new Date(Date.now() + OTP_MIN * 60_000).toISOString(),
  });
  if (error) { console.error(error.message); return { error: "Terjadi kesalahan. Coba lagi." }; }

  try {
    await sendOtpEmail(admin.email, admin.username, code, OTP_MIN);
  } catch (e) {
    console.error(e);
    return { error: "Token gagal dikirim ke Email. Hubungi pengelola situs." };
  }

  await setCookie(PENDING_COOKIE, await sign({ cid, aid: admin.id }, "30m"), 30 * 60);
  return { step: "otp", email: maskEmail(admin.email), sentAt: Date.now() };
}

export type ResendOtpResult = { ok?: boolean; error?: string; email?: string; expiredSession?: boolean };

export async function resendOtpAction(): Promise<ResendOtpResult> {
  if (!isDbConfigured()) return { error: "Database belum dikonfigurasi." };

  const pending = await verify<{ cid?: string; aid?: string }>((await cookies()).get(PENDING_COOKIE)?.value);
  if (!pending?.aid) {
    return { error: "Sesi login habis. Masukkan username dan password lagi.", expiredSession: true };
  }

  const { data: admin } = await db().from("admins").select("*").eq("id", pending.aid).maybeSingle();
  if (!admin) {
    return { error: "Akun admin tidak ditemukan. Silakan masuk ulang.", expiredSession: true };
  }
  if (admin.locked_until && new Date(admin.locked_until) > new Date()) {
    return { error: `Akun terkunci sementara. Coba lagi dalam ${LOCK_MIN} menit.`, expiredSession: true };
  }

  const code = String(randomInt(100000, 1000000));
  const newCid = randomUUID();
  await db().from("otp_challenges").delete().eq("admin_id", admin.id);
  const { error } = await db().from("otp_challenges").insert({
    id: newCid,
    admin_id: admin.id,
    code_hash: hashOtp(code, newCid),
    expires_at: new Date(Date.now() + OTP_MIN * 60_000).toISOString(),
  });
  if (error) {
    console.error(error.message);
    return { error: "Gagal membuat token baru. Coba lagi." };
  }

  try {
    await sendOtpEmail(admin.email, admin.username, code, OTP_MIN);
  } catch (e) {
    console.error(e);
    return { error: "Token gagal dikirim ke Email. Hubungi pengelola situs." };
  }

  await setCookie(PENDING_COOKIE, await sign({ cid: newCid, aid: admin.id }, "30m"), 30 * 60);
  return { ok: true, email: maskEmail(admin.email) };
}

export type OtpState = { error?: string; expired?: boolean };

export async function verifyOtpAction(_: OtpState, fd: FormData): Promise<OtpState> {
  const code = String(fd.get("code") ?? "").replace(/\D/g, "");
  if (code.length !== 6) return { error: "Token terdiri dari 6 angka." };

  const pending = await verify<{ cid?: string }>((await cookies()).get(PENDING_COOKIE)?.value);
  if (!pending?.cid) return { error: "Sesi login habis. Masukkan username dan password lagi.", expired: true };

  const { data: ch } = await db().from("otp_challenges").select("*").eq("id", pending.cid).maybeSingle();
  if (!ch || ch.used || new Date(ch.expires_at) < new Date() || ch.attempts >= OTP_MAX_TRIES)
    return { error: "Token kedaluwarsa atau terlalu banyak percobaan. Ulangi dari awal.", expired: true };

  await db().from("otp_challenges").update({ attempts: ch.attempts + 1 }).eq("id", ch.id);

  const a = Buffer.from(hashOtp(code, ch.id)), b = Buffer.from(ch.code_hash);
  if (a.length !== b.length || !timingSafeEqual(a, b)) return { error: "Token salah." };

  await db().from("otp_challenges").update({ used: true }).eq("id", ch.id);
  (await cookies()).delete(PENDING_COOKIE);
  await setCookie(SESSION_COOKIE, await sign({ aid: ch.admin_id }, "8h"), 8 * 3600);
  redirect("/admin/dashboard");
}

export async function logoutAction() {
  const c = await cookies();
  c.delete(SESSION_COOKIE);
  c.delete(PENDING_COOKIE);
  redirect("/admin");
}
