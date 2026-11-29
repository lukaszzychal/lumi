# Warianty układu wyboru terminu (etap 3, 2026-11-04)

Statyczne prototypy z tokenami z A1 (`shared.css`; fonty z `wizytowka-v2/node_modules`), dane fikcyjne. Zrzuty: `*-mobile.png` (okno 500 px, bo headless Chrome nie schodzi niżej) i `*-desktop.png` (1280 px). Oglądać przez serwer HTTP z katalogu `projects/lumi` (fonty ładują się względną ścieżką).

| Kryterium (pomiar na zrzutach 500 px) | A: oś dnia | B: łuk światła | C: najbliższe wolne |
|---|---|---|---|
| Wolne godziny widoczne bez przewijania (po skróceniu podsumowania do 1 linii) | częściowo: oś zaczyna się ok. 1/3 ekranu, 12 wolnych godzin rozciąga się na ok. 2 ekrany | **tak: wszystkie 12 w jednym ekranie** | tak: najbliższy termin + 6 godzin, reszta niżej |
| Liczba przycisków-godzin w tabulacji | 19 (z zajętymi nieaktywnymi) | **12 (tylko wolne), pod 3 nagłówkami** | 14 + przyciski |
| Stan wybrany/zajęty nie tylko kolorem | tak (przekreślenie, opis dla czytnika) | tak (zajęte w ogóle nie są pokazywane, wolne liczone w nagłówku) | tak |
| Zgodność z metaforą „dzień w oknie salonu” | **najsilniejsza** (gradient światła, oś godzin) | dobra (łuk z pozycją słońca: rano, południe, wieczór) | słaba |
| Prostota implementacji w bloku WP | średnia | **najprostsza** | średnia (dochodzi szukanie najbliższego wolnego) |
| Ryzyko | pusta prawa połowa osi na desktopie, długie przewijanie | mniej „sygnaturowy” | dodatkowy krok „inny dzień” |

**Rekomendacja agenta: B.** Wygrywa na dwóch mierzalnych kryteriach (wszystko w jednym ekranie mobile, najmniej punktów w tabulacji) i jest najprostszy do zbudowania jako blok; metaforę niesie łuk słońca przy nagłówkach części dnia. Element „najbliższy wolny termin” z wariantu C można dodać później nad grupami (bez zmiany reszty).

Zgłoszone przy okazji: w pierwszej wersji karta „Twoja wizyta” zajmowała pół pierwszego ekranu mobile i spychała godziny; na telefonie jest teraz jedną linią, a pełna karta zostaje na desktopie.
