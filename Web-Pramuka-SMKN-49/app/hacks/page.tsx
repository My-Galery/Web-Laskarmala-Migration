import type { Metadata } from "next";
import PageHeader from "@/components/PageHeader";
import JsonLd from "@/components/JsonLd";
import HacksClient from "./HacksClient";
import { getHacks } from "@/lib/content";
import { buildMetadata } from "@/lib/seo";
import { SITE } from "@/lib/site";

const TITLE = "Hacks Kepramukaan: Morse, Semaphore, Pionering, P3K, dan SKU";
const DESC =
  "Kumpulan trik cepat dan jembatan keledai kepramukaan: hafalan sandi Morse dan semaphore, rumus pionering, navigasi darat, P3K, serta simulasi taktis SKU.";

export async function generateMetadata(): Promise<Metadata> {
  const empty = (await getHacks()).length === 0;
  const meta = buildMetadata({
    title: TITLE, description: DESC, path: "/hacks",
    keywords: ["hacks pramuka", "jembatan keledai pramuka", "cara cepat hafal morse", "semaphore", "rumus pionering", "P3K pramuka", "SKU", "bivak"],
  });
  return empty ? { ...meta, robots: { index: false, follow: true } } : meta;
}

export default async function HacksPage() {
  const HACKS = await getHacks();
  const graph = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "Article", headline: TITLE, description: DESC, inLanguage: "id-ID",
        mainEntityOfPage: `${SITE.url}/hacks`,
        author: { "@type": "Organization", name: SITE.fullName },
        publisher: { "@type": "Organization", name: SITE.fullName },
      },
      ...HACKS.map((h) => ({
        "@type": "HowTo", name: h.title, description: h.summary, inLanguage: "id-ID",
        step: h.steps.map((s, i) => ({ "@type": "HowToStep", position: i + 1, text: s })),
      })),
    ],
  };

  return (
    <>
      <JsonLd data={graph} />
      <PageHeader title="Hacks kepramukaan" lead="Trik hafalan dan rumus cepat yang bisa disalin, dicetak, dan dibawa ke lapangan." />
      <HacksClient hacks={HACKS} />
    </>
  );
}
