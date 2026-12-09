/** Animasi loading: lima lampu sinyal Morse menyala bergantian + garis meluncur. */
export default function Loader({ teks = "Memuat halaman" }: { teks?: string }) {
  return (
    <div className="loader-wrap" role="status" aria-live="polite">
      <div className="sinyal" aria-hidden><i /><b /><i /><b /><i /></div>
      <div className="sinyal-garis" aria-hidden />
      <p className="loader-text">{teks}…</p>
    </div>
  );
}
