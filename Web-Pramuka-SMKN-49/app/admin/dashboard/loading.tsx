// Kerangka sementara di dalam dashboard saat data dimuat. Sidebar tetap tampil.
export default function DashboardLoading() {
  return (
    <div className="animate-pulse" role="status" aria-live="polite">
      <span className="sr-only">Memuat…</span>
      <div className="h-8 w-56 rounded-lg bg-slate-200" />
      <div className="mt-3 h-4 w-80 max-w-full rounded bg-slate-200" />
      <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[0, 1, 2, 3].map((i) => <div key={i} className="h-28 rounded-2xl bg-slate-200" />)}
      </div>
      <div className="mt-6 h-56 rounded-2xl bg-slate-200" />
    </div>
  );
}
