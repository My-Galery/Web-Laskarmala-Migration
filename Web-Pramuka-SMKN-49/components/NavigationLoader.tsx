"use client";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import Loader from "./Loader";

const MIN_MS = 550;   // lama minimal loading tampil, agar animasinya sempat terlihat
const MAKS_MS = 8000; // pengaman: loading otomatis hilang jika navigasi tidak kunjung selesai

/** Lapisan loading yang muncul saat pengunjung mengeklik tautan ke halaman lain. Navbar tidak tertutup. */
export default function NavigationLoader() {
  const pathname = usePathname();
  const [busy, setBusy] = useState(false);
  const mulai = useRef(0);

  // 1) Mulai saat ada klik pada tautan internal ke halaman yang berbeda
  useEffect(() => {
    const klik = (e: MouseEvent) => {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = (e.target as Element | null)?.closest?.("a");
      if (!a || (a.target && a.target !== "_self") || a.hasAttribute("download")) return;
      const url = new URL(a.href, window.location.href);
      if (url.origin !== window.location.origin) return;                                   // tautan keluar
      if (url.pathname === window.location.pathname && url.search === window.location.search) return; // halaman sama / hanya #hash
      if (url.pathname.startsWith("/admin") || window.location.pathname.startsWith("/admin")) return; // admin punya loading sendiri
      mulai.current = Date.now();
      setBusy(true);
    };
    document.addEventListener("click", klik, true);
    return () => document.removeEventListener("click", klik, true);
  }, []);

  // 2) Selesai saat alamat halaman sudah berganti, setelah lama minimal terpenuhi
  useEffect(() => {
    if (!busy) return;
    const t = setTimeout(() => setBusy(false), Math.max(0, MIN_MS - (Date.now() - mulai.current)));
    return () => clearTimeout(t);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [pathname]);

  // 3) Pengaman
  useEffect(() => {
    if (!busy) return;
    const t = setTimeout(() => setBusy(false), MAKS_MS);
    return () => clearTimeout(t);
  }, [busy]);

  return <div className="nav-loader" data-busy={busy} aria-hidden={!busy}><Loader /></div>;
}
