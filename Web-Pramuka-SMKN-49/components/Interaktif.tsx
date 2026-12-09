"use client";
import { usePathname } from "next/navigation";
import CursorGlow from "./interaktif/CursorGlow";
import MorseWidget from "./interaktif/MorseWidget";
import ScrollProgress from "./interaktif/ScrollProgress";
import ScrollReveal from "./interaktif/ScrollReveal";

/** Semua efek interaktif dan fitur tambahan dipasang dari sini. Hapus satu baris untuk mematikannya. */
export default function Interaktif() {
  if (usePathname().startsWith("/admin")) return null;
  return (
    <>
      <ScrollProgress />   {/* garis kemajuan gulir di puncak layar */}
      <CursorGlow />       {/* cahaya yang mengikuti kursor */}
      <ScrollReveal />     {/* bagian halaman muncul saat digulir */}
      <MorseWidget />      {/* fitur: penerjemah sandi Morse */}
    </>
  );
}
