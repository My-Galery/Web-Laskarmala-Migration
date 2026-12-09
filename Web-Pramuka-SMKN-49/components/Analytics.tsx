"use client";
import Script from "next/script";
import { usePathname } from "next/navigation";
import { useEffect } from "react";
import { track } from "@/lib/analytics";

const ID = process.env.NEXT_PUBLIC_GA_ID;
const VALID = !!ID && /^G-[A-Z0-9]{6,}$/.test(ID);

export default function Analytics() {
  const pathname = usePathname();
  const skip = pathname.startsWith("/admin"); // halaman admin tidak dilacak

  useEffect(() => {
    if (!VALID || skip) return;
    track("page_view", { page_path: pathname, page_location: window.location.href, page_title: document.title });
  }, [pathname, skip]);

  if (!VALID || skip) return null;
  return (
    <>
      <Script src={`https://www.googletagmanager.com/gtag/js?id=${ID}`} strategy="afterInteractive" />
      <Script id="ga-init" strategy="afterInteractive">{`window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','${ID}',{send_page_view:false});`}</Script>
    </>
  );
}
