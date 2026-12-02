# Ilustracje produktów

Opakowania rysowane w kodzie (bez zdjęć i bez cudzych marek), trzy style z jednej geometrii. Podgląd wszystkich: `styles.png` (wiersze: płaski, rysunek tuszem, low poly).

| Styl | Opis | Waga obrazu (WebP 800×1000) |
|---|---|---|
| `flat` | płaskie kolory z miękkim cieniem walca (wybrany w bramce 1, zastąpiony 2026-12-02) | 5–7 KB |
| `sketch` (na stronie) | kontur tuszem z drżeniem, kreskowanie po stronie cienia, jasne tło | 10–14 KB |
| `lowpoly` | siatka trójkątów cieniowana od lewej, ścięty cień | 7–10 KB |

Odtworzenie: `node assets-src/packshots.mjs`, potem `node assets-src/render.mjs <adres serwera z katalogu repo>` (Chrome i `cwebp`). Obrazy trafiają do `plugins/lumi-shop/assets/products/<styl>/`.
Zmiana stylu na stronie: `make wp ARGS="lumi-shop seed --style=sketch"` (albo `lowpoly`, `flat`).
