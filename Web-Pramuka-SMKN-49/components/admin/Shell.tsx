"use client";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { BarChart3, FlaskConical, Images, Lightbulb, LayoutDashboard, LogOut, Menu, Newspaper, Users, X, Tent, type LucideIcon } from "lucide-react";
import { logoutAction } from "@/app/admin/actions";

const ITEMS: { href: string; label: string; icon: LucideIcon; ownerOnly?: boolean }[] = [
  { href: "/admin/dashboard", label: "Ringkasan", icon: LayoutDashboard },
  { href: "/admin/dashboard/berita", label: "Berita", icon: Newspaper },
  { href: "/admin/dashboard/hacks", label: "Hacks", icon: Lightbulb },
  { href: "/admin/dashboard/galeri", label: "Dokumentasi", icon: Images },
  { href: "/admin/dashboard/analitik", label: "Analitik", icon: BarChart3 },
  { href: "/admin/dashboard/pengguna", label: "Admin", icon: Users, ownerOnly: true },
  { href: "/admin/dashboard/uji", label: "Uji sistem", icon: FlaskConical, ownerOnly: true },
];

export default function Shell({ username, role, children }: { username: string; role: string; children: React.ReactNode }) {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const active = (href: string) => (href === "/admin/dashboard" ? pathname === href : pathname.startsWith(href));

  const nav = (
    <nav aria-label="Menu admin" className="flex flex-col gap-1">
      {ITEMS.filter((i) => !i.ownerOnly || role === "owner").map(({ href, label, icon: Icon }) => (
        <Link key={href} href={href} onClick={() => setOpen(false)} aria-current={active(href) ? "page" : undefined}
          className={`flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors ${active(href) ? "bg-brand text-ink" : "text-white/75 hover:bg-white/10 hover:text-white"}`}>
          <Icon size={18} aria-hidden />{label}
        </Link>
      ))}
    </nav>
  );

  const account = (
    <div className="border-t border-white/10 pt-4">
      <p className="px-3 text-sm font-semibold">{username}</p>
      <p className="px-3 text-xs text-white/60">{role === "owner" ? "Admin utama" : "Admin"}</p>
      <div className="mt-3 flex flex-col gap-1">
        <Link href="/" target="_blank" className="rounded-xl px-3 py-2 text-sm text-white/75 hover:bg-white/10 hover:text-white">Lihat situs</Link>
        <form action={logoutAction}>
          <button className="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm text-white/75 hover:bg-white/10 hover:text-white"><LogOut size={16} aria-hidden />Keluar</button>
        </form>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-surface lg:flex">
      <aside className="hidden w-64 shrink-0 flex-col justify-between bg-ink p-4 text-white lg:sticky lg:top-0 lg:flex lg:h-screen">
        <div>
          <p className="mb-6 flex items-center gap-2.5 px-3 py-2 font-extrabold"><span className="grid h-8 w-8 place-items-center rounded-lg bg-brand text-ink"><Tent size={18} aria-hidden /></span>Panel Admin</p>
          {nav}
        </div>
        {account}
      </aside>

      <div className="min-w-0 flex-1">
        <header className="sticky top-0 z-30 flex items-center justify-between bg-ink px-4 py-3 text-white lg:hidden">
          <span className="font-extrabold">Panel Admin</span>
          <button aria-label={open ? "Tutup menu" : "Buka menu"} aria-expanded={open} onClick={() => setOpen(!open)} className="grid h-9 w-9 place-items-center rounded-lg bg-white/10">
            {open ? <X size={18} /> : <Menu size={18} />}
          </button>
        </header>
        {open && <div className="space-y-4 bg-ink px-4 pb-4 text-white lg:hidden">{nav}{account}</div>}
        <div className="mx-auto max-w-5xl p-5 sm:p-8">{children}</div>
      </div>
    </div>
  );
}
