<?php
/**
 * Sample legal pages of the demo shop (fictional salon). Each is marked as an example; a real shop needs its own
 * texts checked by a lawyer. Paragraphs are plain text; "## " starts a heading.
 *
 * @return array<string, array{title:string, paragraphs:list<string>}>
 */

declare(strict_types=1);

return [
    'regulamin' => [
        'title' => 'Regulamin sklepu (przykładowy)',
        'paragraphs' => [
            'To przykładowy regulamin sklepu demonstracyjnego. Studio Lumi jest fikcyjne: nic tu nie zostanie wysłane, a płatności działają tylko w trybie testowym.',
            '## Kto sprzedaje',
            'Sprzedawcą byłby salon Studio Lumi, ul. Przykładowa 12, Warszawa, kontakt@studiolumi.example. W prawdziwym sklepie w tym miejscu są pełne dane firmy, NIP i numer w rejestrze.',
            '## Zamówienia i ceny',
            'Ceny są cenami brutto w złotych. Przy produktach w promocji podajemy najniższą cenę z 30 dni przed obniżką, a przy kosmetykach także cenę za 100 ml. Umowa zostaje zawarta, gdy potwierdzimy zamówienie mailem.',
            '## Płatność',
            'Płacisz kartą lub BLIKIEM przez Stripe. Nie widzimy danych karty. Kod rabatowy wpisujesz w koszyku.',
            '## Dostawa',
            'Wysyłamy do paczkomatu lub kurierem, albo odbierasz zamówienie w salonie. Koszty i terminy są na stronie Dostawa i zwroty.',
            '## Odstąpienie od umowy',
            'Masz 14 dni od odebrania paczki, żeby odstąpić od umowy bez podawania powodu. Najprościej przez stronę Odstąp od umowy (link jest też w stopce i w mailu z zamówieniem). Kosmetyku w zapieczętowanym opakowaniu po zerwaniu zabezpieczenia nie można zwrócić ze względów higienicznych.',
            '## Karta podarunkowa',
            'Karta podarunkowa jest na usługi w salonie, także na kilka wizyt; resztę salda widać przy rozliczeniu. Niewykorzystaną kartę możesz zwrócić w ciągu 14 dni od zakupu.',
            '## Reklamacje',
            'Jeśli produkt ma wadę, napisz na kontakt@studiolumi.example. Odpowiemy w ciągu 14 dni.',
        ],
    ],
    'dostawa-i-zwroty' => [
        'title' => 'Dostawa i zwroty',
        'paragraphs' => [
            'Sklep jest demonstracyjny: zamówienia nie są wysyłane. Opisujemy, jak to działałoby w prawdziwym salonie.',
            '## Dostawa',
            'Paczkomat: 13,99 zł, zwykle 1–2 dni robocze. Kurier: 16,99 zł, 1–2 dni robocze. Odbiór w salonie: bezpłatnie, następnego dnia roboczego. Od 199 zł dostawa jest bezpłatna.',
            '## Zwrot w 14 dni',
            'Masz 14 dni od odebrania paczki. Wypełnij formularz na stronie Odstąp od umowy: od razu dostaniesz mail z potwierdzeniem, datą i godziną. Potem odeślij produkty w ciągu 14 dni na adres salonu albo przynieś je osobiście.',
            'Oddajemy pieniądze tą samą metodą płatności w ciągu 14 dni od odstąpienia. Jeśli kupiłaś zestaw z rabatem i zwracasz jego część, oddajemy to, co faktycznie zapłaciłaś za te produkty.',
            '## Czego nie przyjmiemy',
            'Kosmetyku, z którego zerwano zabezpieczenie (folię lub plombę), bo nie może wrócić do sprzedaży ze względów higienicznych. Wykorzystanej karty podarunkowej.',
        ],
    ],
];
