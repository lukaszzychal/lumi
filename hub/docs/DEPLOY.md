# Wdrożenie huba Lumi

Stan (2026-11-03): **wdrożone** na https://lumi.lukaszzychal.dev/ (Cloudflare Pages, projekt `lumi-hub`, Direct Upload).

- Adres techniczny: `lumi-hub-nw0.pages.dev` (nazwa `lumi-hub.pages.dev` była zajęta). Rekord DNS: CNAME `lumi` → `lumi-hub-nw0.pages.dev` (proxy włączone).
- Wdrożenie ponowne: `make deploy` w `projects/lumi/hub` (build z `SITE_URL=https://lumi.lukaszzychal.dev`, `ALLOW_INDEXING=false`, potem `wrangler pages deploy dist --project-name lumi-hub`).
- **Uwaga:** `npx wrangler pages project create` (wrangler 4.157) sam zmodyfikował projekt (adapter Cloudflare, `wrangler.jsonc`, nowsze Astro). Projekt Pages tworzymy przez API/panel, a Astro trzymamy na 7.3.8 (7.4.x wymaga Node >=22.23.4).
- Dodając kolejny etap Lumi (np. `lumi-wordpress`): zmień jego wpis w `src/content.ts` ze statusu „planned” na „live” i dodaj `href`.
