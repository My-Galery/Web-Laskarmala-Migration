"use client";
import Link from "next/link";
import { useState } from "react";
import { ExternalLink, Pencil, Search, Trash2 } from "lucide-react";
import { deleteAdmin, deleteItem } from "@/app/admin/dashboard/actions";

export function DeleteButton({ table, id, action = deleteItem }: { table?: string; id: string; action?: (fd: FormData) => Promise<void> }) {
  return (
    <form action={action}>
      {table && <input type="hidden" name="table" value={table} />}
      <input type="hidden" name="id" value={id} />
      <button aria-label="Hapus" title="Hapus"
        onClick={(e) => { if (!confirm("Hapus item ini? Tindakan tidak bisa dibatalkan.")) e.preventDefault(); }}
        className="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-red-50 hover:text-red-700"><Trash2 size={16} /></button>
    </form>
  );
}

export type Row = { id: string; title: string; badge?: string; date?: string; viewHref?: string };

export function DataTable({ rows, table, editBase }: { rows: Row[]; table: string; editBase: string }) {
  const [q, setQ] = useState("");
  const list = rows.filter((r) => r.title.toLowerCase().includes(q.toLowerCase()));
  return (
    <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white">
      <div className="relative border-b border-slate-200 p-3">
        <label htmlFor="cari-tabel" className="sr-only">Cari judul</label>
        <Search size={16} className="pointer-events-none absolute left-6 top-1/2 -translate-y-1/2 text-ink-soft" aria-hidden />
        <input id="cari-tabel" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari judul…"
          className="w-full rounded-lg border border-slate-200 py-2 pl-9 pr-3 text-sm focus:border-brand-deep" />
      </div>
      {list.length === 0 ? (
        <p className="p-8 text-center text-sm text-ink-soft">{rows.length === 0 ? "Belum ada data." : `Tidak ada hasil untuk “${q}”.`}</p>
      ) : (
        <div className="overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="bg-surface text-xs text-ink-soft">
              <tr><th className="px-4 py-3 font-semibold">Judul</th><th className="px-4 py-3 font-semibold">Kategori</th><th className="px-4 py-3 font-semibold">Tanggal</th><th className="px-4 py-3 text-right font-semibold">Aksi</th></tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {list.map((r) => (
                <tr key={r.id} className="hover:bg-surface/60">
                  <td className="max-w-xs px-4 py-3 font-semibold"><span className="line-clamp-2">{r.title}</span></td>
                  <td className="px-4 py-3">{r.badge && <span className="rounded-full bg-brand-tint px-2.5 py-1 text-xs font-semibold text-brand-deep">{r.badge}</span>}</td>
                  <td className="whitespace-nowrap px-4 py-3 text-ink-soft">{r.date ?? "-"}</td>
                  <td className="px-4 py-2">
                    <div className="flex items-center justify-end gap-1">
                      {r.viewHref && <Link href={r.viewHref} target="_blank" aria-label="Lihat di situs" title="Lihat di situs" className="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-brand-tint hover:text-brand-deep"><ExternalLink size={16} /></Link>}
                      <Link href={`${editBase}/${r.id}`} aria-label="Edit" title="Edit" className="grid h-9 w-9 place-items-center rounded-lg text-ink-soft hover:bg-brand-tint hover:text-brand-deep"><Pencil size={16} /></Link>
                      <DeleteButton table={table} id={r.id} />
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

export function AdminList({ admins }: { admins: { id: string; username: string; email: string; role: string }[] }) {
  return (
    <ul className="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
      {admins.map((a) => (
        <li key={a.id} className="flex items-center justify-between gap-3 px-4 py-3 text-sm">
          <span><span className="font-semibold">{a.username}</span> <span className="text-ink-soft">· {a.email} · {a.role === "owner" ? "admin utama" : "admin"}</span></span>
          {a.role !== "owner" && <DeleteButton id={a.id} action={deleteAdmin} />}
        </li>
      ))}
    </ul>
  );
}
