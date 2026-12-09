declare global {
  interface Window { dataLayer?: unknown[] }
}

// gtag() resmi mendorong objek `arguments` ke dataLayer; event yang dikirim sebelum skrip GA siap tetap tertampung.
function gtag(..._args: unknown[]) {
  // eslint-disable-next-line prefer-rest-params
  (window.dataLayer ||= []).push(arguments);
}

export function track(name: string, params: Record<string, string | number> = {}) {
  if (typeof window === "undefined" || !process.env.NEXT_PUBLIC_GA_ID) return;
  gtag("event", name, params);
}
