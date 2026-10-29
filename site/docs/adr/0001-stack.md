# 0001. Stack: Astro 7 + Tailwind v4 + TypeScript, fonty lokalne
- Status: accepted
- Data: 2026-10-28
## Kontekst
Strona statyczna, mobile-first, wynik Lighthouse ≥ 95, brak backendu. Lokalny Node 22.13.1 (Astro 7.4 wymaga ≥ 22.23.4).
## Decyzja
Astro 7.3.8 (wymaga ≥ 22.12), Tailwind v4 przez `@tailwindcss/vite`, Fontsource zamiast Google Fonts, brak JS po stronie klienta (tylko natywny `<details>`).
## Konsekwencje
Zero skryptów klienta; fonty ograniczone do EB Garamond 400 i DM Sans (wariant zmniejszył LCP z 2,9 s do 2,0 s). Aktualizacja do Astro 7.4+ po podniesieniu Node.
## Alternatywy
Next.js/SvelteKit (zbędny JS), czyste HTML (brak optymalizacji obrazów i i18n).
