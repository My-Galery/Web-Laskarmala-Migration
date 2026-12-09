import { BeritaForm } from "@/components/admin/Forms";
import { PageHead } from "@/components/admin/ui";

export default function BaruBerita() {
  const today = new Date().toISOString().slice(0, 10);
  return (<><PageHead title="Tulis berita" /><BeritaForm initial={{ date: today }} /></>);
}
