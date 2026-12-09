"use client";
import { usePathname } from "next/navigation";

// Template dibuat ulang setiap pindah halaman, sehingga animasi .page-in berputar kembali.
// Halaman admin dikecualikan agar sidebar dashboard tidak ikut beranimasi.
export default function Template({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  if (pathname.startsWith("/admin")) return <>{children}</>;
  return <div className="page-in">{children}</div>;
}
