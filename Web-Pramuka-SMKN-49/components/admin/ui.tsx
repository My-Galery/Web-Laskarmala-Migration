import type { ReactNode } from "react";
import Link from "next/link";

export const inputCls = "mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-brand-deep";

export function Field({ label, name, defaultValue, type = "text", rows, hint, required = true, children }: {
  label: string; name: string; defaultValue?: string; type?: string; rows?: number; hint?: string; required?: boolean; children?: ReactNode;
}) {
  return (
    <div>
      <label htmlFor={name} className="block text-sm font-semibold">{label}</label>
      {children ?? (rows
        ? <textarea id={name} name={name} rows={rows} required={required} defaultValue={defaultValue} className={inputCls} />
        : <input id={name} name={name} type={type} required={required} defaultValue={defaultValue} className={inputCls} />)}
      {hint && <p className="mt-1 text-xs text-ink-soft">{hint}</p>}
    </div>
  );
}

export function Select({ name, defaultValue, options }: { name: string; defaultValue?: string; options: { id: string; label: string }[] }) {
  return (
    <select id={name} name={name} required defaultValue={defaultValue ?? ""} className={inputCls}>
      <option value="" disabled>Pilih…</option>
      {options.map((o) => <option key={o.id} value={o.id}>{o.label}</option>)}
    </select>
  );
}

export function ErrorNote({ error }: { error?: string }) {
  return error ? <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{error}</p> : null;
}

export function PageHead({ title, desc, action }: { title: string; desc?: string; action?: { href: string; label: string } }) {
  return (
    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 className="text-2xl font-extrabold tracking-tight">{title}</h1>
        {desc && <p className="mt-1 text-sm text-ink-soft">{desc}</p>}
      </div>
      {action && <Link href={action.href} className="btn btn-primary">{action.label}</Link>}
    </div>
  );
}

export function Banner({ kind = "ok", children }: { kind?: "ok" | "error"; children: ReactNode }) {
  const cls = kind === "ok" ? "bg-emerald-50 text-emerald-800" : "bg-red-50 text-red-700";
  return <p role="status" className={`mb-5 rounded-xl px-4 py-3 text-sm ${cls}`}>{children}</p>;
}

export function Card({ children, className = "" }: { children: ReactNode; className?: string }) {
  return <div className={`rounded-2xl border border-slate-200 bg-white p-5 ${className}`}>{children}</div>;
}
