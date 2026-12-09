import type { Config } from "tailwindcss";

const config: Config = {
  content: ["./app/**/*.{ts,tsx}", "./components/**/*.{ts,tsx}"],
  theme: {
    extend: {
      colors: {
        brand: { DEFAULT: "#6ABCE2", deep: "#1F6F96", tint: "#E6F4FB", soft: "#BFE2F2" },
        ink: { DEFAULT: "#1E293B", soft: "#475569" },
        surface: { DEFAULT: "#F8FAFC", alt: "#F0F4F6" },
      },
      fontFamily: { sans: ["var(--font-jakarta)", "Inter", "system-ui", "sans-serif"] },
    },
  },
  plugins: [],
};
export default config;
