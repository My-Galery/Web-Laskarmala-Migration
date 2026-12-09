"use client";
import Link from "next/link";
import { useActionState, useState } from "react";
import { addAdmin, saveBerita, saveGaleri, saveHack, type FormState } from "@/app/admin/dashboard/actions";
import { WARTA_CATEGORIES } from "@/lib/berita-data";
import { HACK_CATEGORIES } from "@/lib/hacks-data";
import type { Issue } from "@/lib/content-check";
import { Card, ErrorNote, Field, Select, inputCls } from "./ui";

type Init = Record<string, string>;
type A = (s: FormState, fd: FormData) => Promise<FormState>;

function useForm(action: A, initial?: Init) {
  const [s, formAction, pending] = useActionState<FormState, FormData>(action, {});
  const d = (k: string) => s.values?.[k] ?? initial?.[k];
  return { s, formAction, pending, d };
}

function Actions({ pending, label, cancel, withCheck = false }: { pending: boolean; label: string; cancel: string; withCheck?: boolean }) {
  return (
    <div className="flex flex-wrap gap-2">
      <button name="intent" value="publish" disabled={pending} className="btn btn-primary disabled:opacity-60">{pending ? "Memeriksa…" : label}</button>
      {withCheck && <button name="intent" value="check" formNoValidate disabled={pending} className="btn btn-soft disabled:opacity-60">Periksa dulu</button>}
      <Link href={cancel} className="btn btn-soft">Batal</Link>
    </div>
  );
}

function IssueList({ title, tone, items }: { title: string; tone: "red" | "amber"; items: Issue[] }) {
  const box = tone === "red" ? "border-red-200 bg-red-50" : "border-amber-200 bg-amber-50";
  const head = tone === "red" ? "text-red-800" : "text-amber-900";
  return (
    <div className={`rounded-xl border p-4 ${box}`}>
      <p className={`text-sm font-bold ${head}`}>{title} ({items.length})</p>
      <ul className="mt-2 space-y-3">
        {items.map((it, i) => (
          <li key={i} className="text-sm leading-6">
            <span className="mr-2 rounded bg-white/70 px-1.5 py-0.5 text-xs font-semibold">{it.kategori}</span>{it.pesan}
            {it.kutipan && <span className="block text-ink-soft">“{it.kutipan}”</span>}
            {it.saran && <span className="block font-semibold">{it.saran}</span>}
          </li>
        ))}
      </ul>
    </div>
  );
}

function ReportPanel({ s }: { s: FormState }) {
  const r = s.report;
  if (!r) return null;
  const bersih = r.blockers.length === 0 && r.warnings.length === 0;
  return (
    <div className="grid gap-3" role="status">
      {bersih && <p className="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">Lolos pemeriksaan: tidak ditemukan masalah bahasa maupun kualitas.{s.checked && " Klik tombol terbit untuk menayangkan."}</p>}
      {r.blockers.length > 0 && <IssueList title="Harus diperbaiki sebelum terbit" tone="red" items={r.blockers} />}
      {r.warnings.length > 0 && <IssueList title="Peringatan bahasa dan saran" tone="amber" items={r.warnings} />}
      {s.needConfirm && r.blockers.length === 0 && (
        <label className="flex items-start gap-2 text-sm font-semibold">
          <input type="checkbox" name="confirm" value="1" required className="mt-1" />
          Saya sudah membaca peringatan di atas dan tetap ingin menerbitkan.
        </label>
      )}
    </div>
  );
}

export function BeritaForm({ initial }: { initial?: Init }) {
  const { s, formAction, pending, d } = useForm(saveBerita, initial);
  return (
    <form action={formAction}><Card className="grid gap-4">
      {initial?.id && <input type="hidden" name="id" value={initial.id} />}
      <Field label="Judul" name="title" defaultValue={d("title")} />
      <Field label="Ringkasan (tampil di kartu dan hasil Google)" name="excerpt" rows={2} defaultValue={d("excerpt")} />
      <div className="grid gap-4 sm:grid-cols-3">
        <Field label="Kategori" name="category"><Select name="category" defaultValue={d("category")} options={WARTA_CATEGORIES.filter((c) => c !== "Semua").map((c) => ({ id: c, label: c }))} /></Field>
        <Field label="Tanggal" name="date" type="date" defaultValue={d("date")} />
        <Field label="Penulis" name="author" defaultValue={d("author")} />
      </div>
      <Field label="Tag" name="tags" required={false} defaultValue={d("tags")} hint="Pisahkan dengan koma, misalnya: ekspedisi, navigasi" />
      <Field label="Isi berita" name="body" rows={14} defaultValue={d("body")}
        hint={'Pisahkan paragraf dengan baris kosong. Awali baris dengan "## " untuk subjudul, dan "- " untuk daftar.'} />
      <ErrorNote error={s.error} />
      <ReportPanel s={s} />
      <Actions pending={pending} withCheck label={initial?.id ? "Simpan perubahan" : "Terbitkan berita"} cancel="/admin/dashboard/berita" />
    </Card></form>
  );
}

export function HackForm({ initial }: { initial?: Init }) {
  const { s, formAction, pending, d } = useForm(saveHack, initial);
  return (
    <form action={formAction}><Card className="grid gap-4">
      {initial?.id && <input type="hidden" name="id" value={initial.id} />}
      <Field label="Judul hack" name="title" defaultValue={d("title")} />
      <Field label="Kategori" name="category"><Select name="category" defaultValue={d("category")} options={HACK_CATEGORIES.filter((c) => c.id !== "semua").map((c) => ({ id: c.id, label: c.label }))} /></Field>
      <Field label="Ringkasan" name="summary" rows={2} defaultValue={d("summary")} />
      <Field label="Langkah-langkah" name="steps" rows={7} defaultValue={d("steps")} hint="Satu langkah per baris, minimal 2." />
      <Field label="Ringkasan untuk disalin" name="quick" rows={2} defaultValue={d("quick")} hint="Teks yang tersalin saat pengunjung menekan tombol Salin." />
      <Field label="Kata kunci pencarian" name="keywords" required={false} defaultValue={d("keywords")} hint="Pisahkan dengan koma, misalnya: morse, sandi, hafalan" />
      <ErrorNote error={s.error} />
      <ReportPanel s={s} />
      <Actions pending={pending} withCheck label={initial?.id ? "Simpan perubahan" : "Tambah hack"} cancel="/admin/dashboard/hacks" />
    </Card></form>
  );
}

export function GaleriForm({ initial }: { initial?: Init }) {
  const { s, formAction, pending, d } = useForm(saveGaleri, initial);
  const editing = !!initial?.id;
  const [type, setType] = useState<string>(initial?.type ?? "foto");
  return (
    <form action={formAction}><Card className="grid gap-4">
      {editing && <input type="hidden" name="id" value={initial!.id} />}
      <Field label="Judul dokumentasi" name="title" defaultValue={d("title")} />
      {editing ? <input type="hidden" name="type" value={type} /> : (
        <Field label="Jenis" name="type">
          <select id="type" name="type" value={type} onChange={(e) => setType(e.target.value)} className={inputCls}>
            <option value="foto">Foto (unggah berkas)</option><option value="video">Video (tautan)</option>
          </select>
        </Field>
      )}
      {type === "foto" ? (
        <Field label={editing ? "Ganti foto (kosongkan jika tidak diganti)" : "Berkas foto"} name="file" required={!editing}
          hint="JPG, PNG, atau WebP, maksimal 4 MB.">
          {editing && initial?.url && (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={initial.url} alt="Foto saat ini" className="mt-2 h-40 w-auto rounded-xl border border-slate-200 object-cover" />
          )}
          <input id="file" name="file" type="file" accept="image/jpeg,image/png,image/webp" required={!editing} className={inputCls} />
        </Field>
      ) : (
        <Field label="Tautan video (https://…)" name="videoUrl" type="url" defaultValue={d("videoUrl") ?? initial?.url} />
      )}
      <ErrorNote error={s.error} />
      <Actions pending={pending} label={editing ? "Simpan perubahan" : "Tambah dokumentasi"} cancel="/admin/dashboard/galeri" />
    </Card></form>
  );
}

export function AdminForm() {
  const { s, formAction, pending, d } = useForm(addAdmin);
  return (
    <form action={formAction}><Card className="grid max-w-xl gap-4">
      <Field label="Username" name="username" defaultValue={d("username")} />
      <Field label="Password sementara" name="password" type="password" hint="Minimal 10 karakter. Sampaikan langsung ke admin baru." />
      <Field label="Alamat email (penerima token masuk)" name="email" type="email" defaultValue={d("email")} hint="Contoh: admin@gmail.com" />
      <ErrorNote error={s.error} />
      <div><button disabled={pending} className="btn btn-primary disabled:opacity-60">{pending ? "Menyimpan…" : "Tambah admin"}</button></div>
    </Card></form>
  );
}
