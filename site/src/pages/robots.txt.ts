import type { APIRoute } from "astro";
import { allowIndexing, siteUrl } from "../config";

// Decyzja o crawlerach AI jest świadoma (docs/SEO-GEO.md). Przy ALLOW_INDEXING=true:
// wyszukiwanie i cytowanie dozwolone; trening: do decyzji autora (domyślnie dozwolony, wpisz Disallow, by zablokować).
export const GET: APIRoute = () => {
  const body = allowIndexing
    ? ["User-agent: *", "Allow: /", "", `Sitemap: ${new URL("/sitemap-index.xml", siteUrl)}`, ""].join("\n")
    : ["User-agent: *", "Disallow: /", ""].join("\n");
  return new Response(body, { headers: { "Content-Type": "text/plain; charset=utf-8" } });
};
