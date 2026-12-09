"use client";
import { usePathname } from "next/navigation";
import { useEffect } from "react";

/* Bagian halaman yang berada DI BAWAH layar muncul dengan halus saat digulir ke sana.
   Bagian yang sudah terlihat saat halaman dibuka tidak disentuh (sudah dianimasikan oleh .page-in).
   Jika JavaScript gagal, semua bagian tetap terlihat (kelas disembunyikan baru ditambahkan oleh skrip ini). */
const SEL = "main section, main article, main figure, main aside, main ol > li, main ul > li";

export default function ScrollReveal() {
  const pathname = usePathname();
  useEffect(() => {
    if (pathname.startsWith("/admin")) return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const seen = new WeakSet<Element>();
    const io = new IntersectionObserver((entries) => {
      for (const e of entries) if (e.isIntersecting) { (e.target as HTMLElement).classList.add("rv-on"); io.unobserve(e.target); }
    }, { rootMargin: "0px 0px -8% 0px", threshold: 0.08 });

    const scan = () => {
      const vh = window.innerHeight;
      document.querySelectorAll<HTMLElement>(SEL).forEach((el) => {
        if (seen.has(el)) return;
        seen.add(el);
        if (el.parentElement?.closest(SEL)) return;                       // hanya blok terluar
        if (el.closest("[data-no-reveal], header, footer, nav, .cine")) return;
        if (el.getBoundingClientRect().top < vh * 0.9) return;            // sudah terlihat: biarkan
        const urutan = Array.from(el.parentElement?.children ?? []).indexOf(el);
        el.style.setProperty("--rd", `${Math.min(urutan, 5) * 70}ms`);     // berurutan antar saudara
        el.classList.add("rv");
        io.observe(el);
      });
    };
    const awal = setTimeout(scan, 250); // tunggu animasi masuk halaman selesai
    let debounce: ReturnType<typeof setTimeout>;
    const mo = new MutationObserver(() => { clearTimeout(debounce); debounce = setTimeout(scan, 100); }); // konten yang dimuat belakangan
    mo.observe(document.querySelector("main") ?? document.body, { childList: true, subtree: true });
    return () => { clearTimeout(awal); clearTimeout(debounce); mo.disconnect(); io.disconnect(); };
  }, [pathname]);
  return null;
}
