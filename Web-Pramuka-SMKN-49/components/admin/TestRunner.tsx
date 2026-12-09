"use client";
import { useState, useTransition } from "react";
import { AlertTriangle, CheckCircle2, Copy, MinusCircle, Play, XCircle } from "lucide-react";
import { runSystemTest, type TestResult, type TestStatus } from "@/app/admin/dashboard/uji/actions";
import { Card } from "./ui";

const STYLE: Record<TestStatus, { label: string; cls: string; Icon: typeof CheckCircle2 }> = {
  ok: { label: "Berhasil", cls: "text-emerald-700", Icon: CheckCircle2 },
  gagal: { label: "Gagal", cls: "text-red-700", Icon: XCircle },
  peringatan: { label: "Peringatan", cls: "text-amber-700", Icon: AlertTriangle },
  lewati: { label: "Dilewati", cls: "text-ink-soft", Icon: MinusCircle },
};

export default function TestRunner() {
  const [res, setRes] = useState<TestResult[] | null>(null);
  const [err, setErr] = useState("");
  const [copied, setCopied] = useState(false);
  const [pending, start] = useTransition();

  const run = () => start(async () => {
    setErr(""); setRes(null);
    try { setRes(await runSystemTest()); } catch (e) { setErr(e instanceof Error ? e.message : "Uji terhenti sebelum selesai."); }
  });

  const count = (s: TestStatus) => res?.filter((r) => r.status === s).length ?? 0;
  const groups = res ? [...new Set(res.map((r) => r.group))] : [];

  async function copy() {
    if (!res) return;
    const text = res.map((r) => `[${STYLE[r.status].label}] ${r.group} > ${r.name}${r.detail ? `: ${r.detail}` : ""}${r.fix && r.status !== "ok" ? ` (Perbaikan: ${r.fix})` : ""}`).join("\n");
    try { await navigator.clipboard.writeText(text); setCopied(true); setTimeout(() => setCopied(false), 2000); } catch { window.prompt("Salin laporan:", text); }
  }

  return (
    <div>
      <div className="flex flex-wrap items-center gap-3">
        <button onClick={run} disabled={pending} className="btn btn-primary disabled:opacity-60"><Play size={16} aria-hidden />{pending ? "Menjalankan uji…" : "Jalankan uji sistem"}</button>
        {res && <button onClick={copy} className="btn btn-soft"><Copy size={16} aria-hidden />{copied ? "Tersalin" : "Salin laporan"}</button>}
      </div>
      {pending && <p className="mt-3 text-sm text-ink-soft" role="status">Sedang menguji. Pertama kali bisa sampai 1–2 menit karena setiap halaman dikompilasi dulu. Jangan tutup halaman ini.</p>}
      {err && <p role="alert" className="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{err}</p>}

      {res && (
        <>
          <div className="mt-6 flex flex-wrap gap-2 text-sm font-semibold">
            <span className="rounded-full bg-emerald-50 px-3 py-1 text-emerald-800">{count("ok")} berhasil</span>
            <span className="rounded-full bg-red-50 px-3 py-1 text-red-800">{count("gagal")} gagal</span>
            <span className="rounded-full bg-amber-50 px-3 py-1 text-amber-900">{count("peringatan")} peringatan</span>
            <span className="rounded-full bg-slate-100 px-3 py-1">{count("lewati")} dilewati</span>
          </div>
          <div className="mt-5 grid gap-5">
            {groups.map((g) => (
              <Card key={g} className="!p-0 overflow-hidden">
                <p className="border-b border-slate-100 bg-surface px-5 py-3 font-bold">{g}</p>
                <ul className="divide-y divide-slate-100">
                  {res.filter((r) => r.group === g).map((r, i) => {
                    const { label, cls, Icon } = STYLE[r.status];
                    return (
                      <li key={i} className="flex gap-3 px-5 py-3 text-sm">
                        <Icon size={18} className={`mt-0.5 shrink-0 ${cls}`} aria-label={label} />
                        <div className="min-w-0">
                          <p className="font-semibold">{r.name}</p>
                          {r.detail && <p className="mt-0.5 break-words text-ink-soft">{r.detail}</p>}
                          {r.fix && r.status !== "ok" && <p className="mt-1"><span className="font-semibold">Perbaikan:</span> {r.fix}</p>}
                        </div>
                      </li>
                    );
                  })}
                </ul>
              </Card>
            ))}
          </div>
        </>
      )}
    </div>
  );
}
