# Źródła i licencje materiałów (Studio Lumi, rezerwacje)

Zasada projektu: każdy obraz, font i zewnętrzny materiał ma tu wpis (źródło, narzędzie, licencja, zmiany).

## Obrazy
| Plik | Użycie | Pochodzenie | Licencja | Zmiany |
|---|---|---|---|---|
| `theme/lumi/assets/images/hero-interior.webp` (1408×768) i `hero-interior-800.webp` | tło sekcji hero strony głównej | wygenerowany obraz ze Stitcha (Google), ten sam plik co w projekcie A1 `projects/lumi/wizytowka-v2/src/assets` (suma SHA256 identyczna); prompt i dokładna data generowania nie są zapisane | Warunki Google (obowiązują od 2026-07-30, https://policies.google.com/terms?hl=pl): Google „nie będzie zgłaszać praw własności” do wygenerowanych treści; nie znaleziono zakazu użycia publicznego lub komercyjnego ani wymogu podpisu. Nie wolno podawać obrazu za dzieło człowieka. Osobnych warunków Stitcha nie udało się odczytać (strona bez treści poza JS). Sprawdzone 2026-11-28 | konwersja do WebP, kadr i zmniejszenie wersji na telefon; na stronie przyciemnienie gradientem w kolorze palety (`style.css`, `.lumi-hero`) |
| `theme/lumi/assets/images/gallery-1…6-*.webp` | galeria strony głównej | te same wygenerowane obrazy co w A1 (`wizytowka-v2/src/assets/img`); z `gallery-2-tools` usunięty wcześniej grawer prawdziwej marki | jak wyżej | WebP, szerokość 800 px |
| `theme/lumi/assets/favicon.svg` | ikona strony | własna, narysowana w kodzie | własność projektu | nie dotyczy |

Stan wiedzy (2026-11-09): to zdjęcie przedstawia fikcyjny salon (napis „STUDIO LUMI” w obrazie jest częścią wygenerowanej sceny). Stopka strony mówi, że zdjęcia są fikcyjne lub wygenerowane. Brak dowodu ręcznej obróbki.

## Czcionki
| Font | Źródło | Licencja |
|---|---|---|
| EB Garamond (400) | pakiet Fontsource / Google Fonts, pliki lokalne w `theme/lumi/assets/fonts/` | SIL Open Font License 1.1 |
| DM Sans (zmienny) | pakiet Fontsource / Google Fonts, pliki lokalne w `theme/lumi/assets/fonts/` | SIL Open Font License 1.1 |

Pliki `*-polish-*` to wycinek (tylko polskie litery) z plików latin-ext, zrobiony fonttools 2026-11-28.

(Licencje fontów podane z wiedzy o tych krojach; pliki licencji w repozytorium nie zostały sprawdzone w tej sesji.)
