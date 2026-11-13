import type { APIRoute } from "astro";
import { allowIndexing, siteUrl } from "../content";

export const GET: APIRoute = () => {
  const body = allowIndexing
    ? `User-agent: *\nAllow: /\n\nSitemap: ${new URL("sitemap-index.xml", siteUrl)}\n`
    : "User-agent: *\nDisallow: /\n";
  return new Response(body, { headers: { "content-type": "text/plain; charset=utf-8" } });
};
