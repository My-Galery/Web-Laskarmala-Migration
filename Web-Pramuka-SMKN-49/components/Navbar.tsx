"use client";
import Link from "next/link";
import Image from "next/image";
import { usePathname } from "next/navigation";
import { useState } from "react";
import { Menu, X } from "lucide-react";
import { NAV, SITE } from "@/lib/site";
import { LOGO } from "@/lib/branding";
import NavLinks from "./NavLinks";
import TopBar from "./TopBar";

export default function Navbar() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const isActive = (href: string) => (href === "/" ? pathname === "/" : pathname.startsWith(href));

  return (
    <header className="no-print sticky top-0 z-40 border-b border-slate-200/70 bg-white/90 backdrop-blur">
      <TopBar />
      <div className="container-page flex h-16 items-center justify-between">
        <Link href="/" className="flex items-center gap-2.5 font-extrabold tracking-tight" onClick={() => setOpen(false)}>
          <Image src={LOGO.src} alt={`Logo ${SITE.name}`} width={LOGO.lebar} height={LOGO.tinggi} className="h-9 w-9 object-contain" priority />
          {SITE.name}
        </Link>

        <NavLinks />

        <button className="grid h-10 w-10 place-items-center rounded-lg border border-slate-200 lg:hidden"
          aria-expanded={open} aria-controls="menu-mobile" aria-label={open ? "Tutup menu" : "Buka menu"}
          onClick={() => setOpen(!open)}>
          {open ? <X size={20} /> : <Menu size={20} />}
        </button>
      </div>

      {open && (
        <nav id="menu-mobile" aria-label="Navigasi seluler" className="menu-turun border-t border-slate-200 bg-white lg:hidden">
          <div className="container-page flex flex-col py-3">
            {NAV.map((n) => (
              <Link key={n.href} href={n.href} onClick={() => setOpen(false)}
                className={`rounded-lg px-3 py-3 text-base font-semibold ${isActive(n.href) ? "bg-brand-tint text-brand-deep" : ""}`}>
                {n.label}
              </Link>
            ))}
          </div>
        </nav>
      )}
    </header>
  );
}
