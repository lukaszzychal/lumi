# 0003. Źródło designu i obrazów
- Status: accepted
- Data: 2026-10-28
## Decyzja
Design: wariant 3 ze Stitcha (wybór autora; bez generowania nowego). Obrazy: 7 plików pobranych lokalnie z projektu Stitch (1408×768, AVIF/WebP przez `astro:assets`), zastępcze do czasu zdjęć własnych.
## Ryzyka i uwagi
- Warunki użycia obrazów wygenerowanych przez Stitch: `bookings/docs/CREDITS.md` (sprawdzone 2026-11-28).
- **Retusz 2026-10-28:** z `gallery-2-tools.jpg` usunięto grawer „MIZUTANI” i japońskie znaki z ostrza (prawdziwa marka); oryginał w `docs/source-images/`. Napisy „STUDIO LUMI” (ściana, lada, etykieta butelki „Hydrate”) to nasza fikcyjna marka i zostają jako szyld; reguła: dozwolony własny szyld, zakazane prawdziwe marki i teksty w obrazach poza nazwą salonu.
- Na obrazach jest wygenerowany tekst (napis „STUDIO LUMI”, etykiety na butelce, nazwa na nożyczkach) oraz twarze; na stronie opisane jako „zdjęcia poglądowe wygenerowane przez AI”.
- Teksty `alt` w Stitchu były promptami generatora; zastąpione krótkimi opisami PL/EN.
