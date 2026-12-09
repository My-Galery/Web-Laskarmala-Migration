"use client";
import { useEffect, useRef } from "react";

/* =====================================================================
   CAHAYA BIRU DI SEKITAR KURSOR
   Ukuran lingkaran = ukuran kursor x RASIO.  Kursor panah standar kira-kira 20 piksel tingginya,
   jadi dengan rasio 1,5 : 1 lingkarannya 30 piksel.
   ===================================================================== */
const UKURAN_KURSOR = 20; // perkiraan tinggi kursor (piksel). Ubah jika kursor Anda lebih besar.
const RASIO = 1.5;        // perbandingan lingkaran : kursor
const GESER_X = 4;        // geser pusat lingkaran agar melingkupi badan panah, bukan hanya ujungnya
const GESER_Y = 8;
const KELEMBUTAN = 0.35;  // 1 = menempel persis di kursor, makin kecil makin meluncur

export const DIAMETER = UKURAN_KURSOR * RASIO;

export default function CursorGlow() {
  const el = useRef<HTMLDivElement>(null);
  useEffect(() => {
    const ok = window.matchMedia("(hover: hover) and (pointer: fine)").matches && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!ok || !el.current) return;
    const node = el.current;
    const r = DIAMETER / 2;
    let x = -999, y = -999, tx = x, ty = y, raf = 0;
    const loop = () => {
      x += (tx - x) * KELEMBUTAN; y += (ty - y) * KELEMBUTAN;
      node.style.transform = `translate3d(${x + GESER_X - r}px, ${y + GESER_Y - r}px, 0)`;
      raf = Math.abs(tx - x) + Math.abs(ty - y) > 0.3 ? requestAnimationFrame(loop) : 0;
    };
    const move = (e: PointerEvent) => {
      if (e.pointerType === "touch") return;
      if (x === -999) { x = e.clientX; y = e.clientY; }
      tx = e.clientX; ty = e.clientY; node.style.opacity = "1";
      if (!raf) raf = requestAnimationFrame(loop);
    };
    const keluar = () => { node.style.opacity = "0"; };
    window.addEventListener("pointermove", move, { passive: true });
    document.documentElement.addEventListener("mouseleave", keluar);
    return () => { window.removeEventListener("pointermove", move); document.documentElement.removeEventListener("mouseleave", keluar); cancelAnimationFrame(raf); };
  }, []);
  return <div ref={el} className="cursor-glow no-print" style={{ width: DIAMETER, height: DIAMETER }} aria-hidden />;
}
