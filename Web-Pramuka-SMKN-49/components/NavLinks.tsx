"use client";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useCallback, useLayoutEffect, useRef, useState } from "react";
import { NAV } from "@/lib/site";

/** Menu desktop dengan sorotan yang meluncur ke menu aktif saat pindah halaman. */
export default function NavLinks() {
  const pathname = usePathname();
  const refs = useRef<(HTMLAnchorElement | null)[]>([]);
  const [pill, setPill] = useState<{ x: number; w: number } | null>(null);
  const [siap, setSiap] = useState(false); // false = belum ada animasi, supaya tidak meluncur dari kiri saat pertama dimuat

  const aktif = NAV.findIndex((n) => (n.href === "/" ? pathname === "/" : pathname.startsWith(n.href)));

  const ukur = useCallback(() => {
    const el = refs.current[aktif];
    setPill(el ? { x: el.offsetLeft, w: el.offsetWidth } : null);
  }, [aktif]);

  useLayoutEffect(() => {
    ukur();
    const id = requestAnimationFrame(() => setSiap(true));
    window.addEventListener("resize", ukur);
    document.fonts?.ready.then(ukur); // ukur ulang setelah font selesai dimuat (lebar teks bisa berubah)
    return () => { cancelAnimationFrame(id); window.removeEventListener("resize", ukur); };
  }, [ukur]);

  return (
    <nav aria-label="Navigasi utama" className="relative hidden items-stretch gap-1 lg:flex">
      {pill && (
        <span aria-hidden className={`absolute inset-y-0 left-0 rounded-lg bg-brand-tint ${siap ? "nav-pill" : ""}`}
          style={{ width: pill.w, transform: `translateX(${pill.x}px)` }} />
      )}
      {NAV.map((n, i) => (
        <Link key={n.href} href={n.href} ref={(el) => { refs.current[i] = el; }}
          aria-current={i === aktif ? "page" : undefined}
          className={`relative z-10 rounded-lg px-3 py-2 text-sm font-semibold transition-colors duration-300 ${
            i === aktif ? `text-brand-deep ${pill ? "" : "bg-brand-tint"}` : "text-ink-soft hover:text-ink"}`}>
          {n.label}
        </Link>
      ))}
    </nav>
  );
}
