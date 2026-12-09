// Membuat admin utama (owner).
// Cara 1 (interaktif):  npm run admin:create
// Cara 2 (tanpa tanya): npm run admin:create -- --username=ridho --email=admin@gmail.com --password=KataSandiPanjang123
import { createClient } from "@supabase/supabase-js";
import bcrypt from "bcryptjs";
import readline from "node:readline";

const url = process.env.SUPABASE_URL, key = process.env.SUPABASE_SERVICE_ROLE_KEY;
if (!url || !key) {
  console.error("SUPABASE_URL / SUPABASE_SERVICE_ROLE_KEY belum terbaca dari .env.local.");
  console.error("Pastikan file .env.local ada di folder proyek (sejajar package.json) dan sudah disimpan.");
  process.exit(1);
}

const args = Object.fromEntries(
  process.argv.slice(2).filter((a) => a.startsWith("--") && a.includes("=")).map((a) => [a.slice(2, a.indexOf("=")), a.slice(a.indexOf("=") + 1)]),
);

let rl: readline.Interface | null = null;
let finished = false;
function getRl() {
  if (rl) return rl;
  rl = readline.createInterface({ input: process.stdin, output: process.stdout });
  rl.on("close", () => {
    if (!finished) {
      console.error("\nInput tertutup sebelum selesai, jadi proses dihentikan.");
      console.error("Coba jalankan di terminal biasa (bukan 'JavaScript Debug Terminal'), atau pakai cara tanpa tanya:");
      console.error("npm run admin:create -- --username=NAMA --email=EMAIL@EXAMPLE.COM --password=PASSWORD_MIN_10_KARAKTER");
      process.exit(1);
    }
  });
  return rl;
}

const ask = (label: string, prompt: string) => new Promise<string>((resolve) => {
  if (args[label]) return resolve(args[label].trim());
  getRl().question(prompt, (a) => resolve(a.trim()));
});

function normalizeEmail(input: string) {
  const email = input.trim().toLowerCase();
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email) ? email : null;
}

(async () => {
  const username = (await ask("username", "Username admin: ")).toLowerCase();
  if (!/^[a-z0-9_.-]{3,30}$/.test(username)) throw new Error("Username 3–30 karakter: huruf kecil, angka, titik, strip, garis bawah.");
  const password = await ask("password", "Password (minimal 10 karakter; terlihat saat diketik): ");
  if (password.length < 10) throw new Error("Password minimal 10 karakter.");
  const email = normalizeEmail(await ask("email", "Alamat email penerima token (contoh admin@gmail.com): "));
  if (!email) throw new Error("Alamat email tidak valid.");

  const supabase = createClient(url, key, { auth: { persistSession: false } });
  const { error } = await supabase.from("admins").insert({
    username, email, password_hash: await bcrypt.hash(password, 12), role: "owner",
  });
  if (error) throw new Error(error.code === "23505" ? "Username atau email sudah ada." : error.message);
  console.log(`\nBERHASIL: admin utama "${username}" dibuat. Token masuk akan dikirim ke ${email}.`);
  console.log("Sebaiknya bersihkan layar terminal (ketik: cls) karena password tadi terlihat.");
})()
  .catch((e) => { console.error("\nGagal:", e.message); process.exitCode = 1; })
  .finally(() => { finished = true; rl?.close(); });
