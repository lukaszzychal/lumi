# DESIGN

## Kierunek
- Źródło: **wariant 3 ze Stitcha** („witty editorial”), system designu: `desing/stich/.../studio_lumi/DESIGN.md`; metafora: „Poranne światło w oknie salonu”
- Referencje: `docs/references/lumi-references.md` (v1), design Stitcha
- Jeden „odważny” element: duże zdjęcie wnętrza z nagłówkiem na obrazie i manifestowy nagłówek serifowy

## Tokeny
- Kolory (Stitch + nasze zakazy): surface `#FFF8F6`, blush `#EFC5B8`, terakota `#9E4F2A` (akcent, przyciski), brąz `#3B2A22`/`#271811` (tekst); tokeny w `src/styles/global.css`
- Typografia: **EB Garamond** (nagłówki, 400; `taste-design` zakazuje Garamonda, wybór autora/Stitcha wygrywa) + **DM Sans** (tekst); skala: display 56/64, h-lg 40/48, h-md 28/36, h-sm 22/30, title 19/26, body 15/24, label 11–14
- Odstępy i siatka (asymetria, zmienny rytm sekcji):
- Zaokrąglenia: 2/4/8/12 px (`rounded-sm/md/lg/xl`), bez „pill”
- Ruch: jedna własna krzywa `cubic-bezier(...)`, skala czasów, jeden efekt-bohater, `prefers-reduced-motion`

## Zakazy (anty-AI-slop)
- Bez gradientów fiolet–niebieski i bez glassmorphism
- Bez wyśrodkowanego hero z hasłem + 2 przyciskami jako domyślnego układu
- Bez sekcji „3 karty z ikoną i krótkim tekstem”
- Bez Inter/Roboto/Poppins jako jedynego fontu
- Bez emoji w nagłówkach i przyciskach
- Zaokrąglenia: tylko wartości z tokenów, nie wszystko „rounded-2xl”
- Bez sztucznych logotypów klientów, opinii i liczb (przykładowe treści oznaczone jako demo)
- Bez słów: bezproblemowy, rewolucyjny, odblokuj, przenieś na wyższy poziom, innowacyjny, kompleksowy, w dzisiejszym dynamicznym świecie

## Różnice względem Stitcha (port do produkcji)
Bez Tailwind CDN i Google Fonts/Material Symbols (build + fonty lokalne + brak ikon), obrazy lokalne AVIF/WebP z opisowym `alt`, nagłówek bez `backdrop-blur`, zunifikowane godziny, usunięte nazwy marek/„rytuał”/fałszywy „status atelier”/gwiazdki, A1 bez rezerwacji online (telefon/WhatsApp), pełne PL i EN. Dodane względem Stitcha: baner demo, mapa z trasą w sekcji kontakt (ładowana po kliknięciu), 404.

## Mobile-first (obowiązkowe)
- Projektuj i koduj od 360–390 px w górę; makiety i zrzuty najpierw mobilne, desktop jako rozszerzenie (Tailwind: style bazowe = mobile, warianty `sm:`/`md:`/`lg:`; bez `max-width` jako głównej strategii).
- Kolejność treści zgodna z mobilną: najważniejsze (co, gdzie, kiedy, jak się umówić) w pierwszym ekranie.
- Cele dotykowe ≥ 44 px (WCAG min. 24 px), stały pasek akcji (zadzwoń / napisz / umów) w zasięgu kciuka.
- Obrazy responsywne (`srcset`, `sizes`), mniejsze zasoby na mobile; Lighthouse i Core Web Vitals mierzone w trybie mobilnym.
- Test na prawdziwym telefonie (lub emulacji z throttlingiem) przed bramką 3.

## Dostępność (ma pierwszeństwo przed efektownością)
WCAG 2.1/2.2 AA: kontrast, fokus, klawiatura, alt, etykiety, `prefers-reduced-motion`.
