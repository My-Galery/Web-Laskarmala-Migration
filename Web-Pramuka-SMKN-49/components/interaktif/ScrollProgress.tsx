"use client";
import { useEffect, useRef } from "react";

/** Garis tipis di puncak layar yang memanjang mengikuti seberapa jauh halaman digulir. */
export default function ScrollProgress() {
  const bar = useRef<HTMLDivElement>(null);
  useEffect(() => {
    let raf = 0;
    const update = () => {
      raf = 0;
      const el = document.documentElement;
      const max = el.scrollHeight - el.clientHeight;
      const p = max > 8 ? Math.min(1, Math.max(0, el.scrollTop / max)) : 0;
      if (bar.current) { bar.current.style.transform = `scaleX(${p})`; bar.current.style.opacity = max > 8 ? "1" : "0"; }
    };
    const onScroll = () => { if (!raf) raf = requestAnimationFrame(update); };
    update();
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
    return () => { window.removeEventListener("scroll", onScroll); window.removeEventListener("resize", onScroll); cancelAnimationFrame(raf); };
  }, []);
  return <div ref={bar} className="scroll-progres no-print" aria-hidden />;
}
