// @ts-check
import { defineConfig } from "astro/config";
import tailwindcss from "@tailwindcss/vite";
import sitemap from "@astrojs/sitemap";

// SEO/GEO/AI-SEO są PRZYGOTOWANE i włączane flagą (docs/SEO-GEO.md w Portfolio360).
// Domyślnie indeksowanie jest WYŁĄCZONE (demo z fikcyjnymi danymi).
const allowIndexing = process.env.ALLOW_INDEXING === "true";
const site = process.env.SITE_URL ?? "https://lumi.lukaszzychal.dev";

export default defineConfig({
  site,
  trailingSlash: "always",
  i18n: { defaultLocale: "pl", locales: ["pl", "en"], routing: { prefixDefaultLocale: false } },
  integrations: allowIndexing ? [sitemap({ i18n: { defaultLocale: "pl", locales: { pl: "pl", en: "en" } } })] : [],
  // Skrypty zawsze jako osobne pliki (CSP script-src 'self' blokuje inline).
  vite: { plugins: [tailwindcss()], build: { assetsInlineLimit: 0 } },
  build: { inlineStylesheets: "always" },
});
