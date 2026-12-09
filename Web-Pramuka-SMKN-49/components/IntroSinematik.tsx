"use client";
import { useCallback, useEffect, useState, type CSSProperties } from "react";
import { SITE } from "@/lib/site";

/* =====================================================================
    INTRO NAMA AMBALAN (Otomatis & Tanpa Jeda)
    ================================================================     */
const DURASI_MS = 2500;         // durasi pas saat animasi selesai tanpa jeda diam
const DURASI_RINGKAS_MS = 1000; // untuk mode "kurangi gerakan"
const TUTUP_MS = 650;           // durasi penutupan lensa

export default function IntroSinematik() {
  const [fase, setFase] = useState<"main" | "tutup" | "selesai">("main");
  const [ringkas, setRingkas] = useState(false);
  const selesai = fase === "selesai";

  const tutup = useCallback(() => setFase((f) => (f === "main" ? "tutup" : f)), []);

  // Sudah pernah tampil di sesi ini? Maka tidak diputar sama sekali.
  useEffect(() => {
    queueMicrotask(() => {
      if (document.documentElement.dataset.intro === "skip") { setFase("selesai"); return; }
      setRingkas(window.matchMedia("(prefers-reduced-motion: reduce)").matches);
    });
  }, []);

  // Selama intro: kunci gulir, nonaktifkan isi situs di belakangnya
  useEffect(() => {
    if (selesai) return;
    const bagian = Array.from(document.querySelectorAll("header, main, footer"));
    bagian.forEach((e) => e.setAttribute("inert", ""));
    const lama = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      bagian.forEach((e) => e.removeAttribute("inert"));
      document.body.style.overflow = lama;
    };
  }, [selesai]);

  // Langsung otomatis menutup begitu animasi selesai
  useEffect(() => {
    if (fase !== "main") return;
    const t = setTimeout(tutup, ringkas ? DURASI_RINGKAS_MS : DURASI_MS);
    return () => clearTimeout(t);
  }, [fase, ringkas, tutup]);

  // Pengaman transisi selesai
  useEffect(() => {
    if (fase !== "tutup") return;
    const t = setTimeout(() => setFase("selesai"), TUTUP_MS + 100);
    return () => clearTimeout(t);
  }, [fase]);

  if (selesai) return null;

  const kata = SITE.name.split(" ").filter(Boolean);
  let n = 0;

  return (
    <div
      className="cine"
      data-fase={fase}
      role="dialog"
      aria-modal="true"
      aria-label="Pengantar situs"
      onAnimationEnd={(e) => {
        if (e.target === e.currentTarget && (e.animationName === "cineLensa" || e.animationName === "cineFade")) setFase("selesai");
      }}
    >
      <p className="sr-only">Animasi pembuka situs.</p>
      <div className="cine-cahaya" aria-hidden />
      <div className="cine-isi" aria-hidden>
        <p className="cine-nama">
          {kata.map((k, wi) => (
            <span key={wi} className="kata">
              {[...k].map((c) => {
                const i = n++;
                return <span key={i} className="h" style={{ "--i": i } as CSSProperties}>{c}</span>;
              })}
            </span>
          ))}
        </p>
      </div>
    </div>
  );
}
