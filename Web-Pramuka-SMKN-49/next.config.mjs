/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  experimental: { serverActions: { bodySizeLimit: "5mb" } }, // unggah foto galeri
  // Halaman Berita sudah digabung ke Galeri. Tautan lama (dari Google, WhatsApp, dll.) dialihkan otomatis.
  async redirects() {
    return [
      { source: "/berita", destination: "/galeri#berita", permanent: true },
      { source: "/berita/:slug", destination: "/galeri/:slug", permanent: true },
    ];
  },
};
export default nextConfig;
