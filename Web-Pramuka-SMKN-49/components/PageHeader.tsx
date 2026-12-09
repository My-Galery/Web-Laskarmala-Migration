import { serif } from "@/lib/fonts";
import s from "./PageHeader.module.css";

export default function PageHeader({ title, lead }: { title: string; lead: string }) {
  return (
    <section className={s.head}>
      <div className="container-page py-14 md:py-20">
        <h1 className={`${serif.className} max-w-3xl text-4xl font-medium leading-tight tracking-tight md:text-6xl`}>{title}</h1>
        <p className="mt-4 max-w-2xl text-lg leading-8 text-ink-soft">{lead}</p>
      </div>
    </section>
  );
}
