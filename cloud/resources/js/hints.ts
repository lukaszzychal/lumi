/**
 * Short explanations behind the "?" buttons (components/Hint.vue). All hint copy lives here.
 * Remove-button hints are keyed by the label the server sends (App\Http\Removal).
 */
export const removeHints: Record<string, string> = {
    'Usuń': 'Usuwa na stałe. Ta opcja jest tylko tam, gdzie nic w historii (wizyty, ruchy magazynu, SMS-y) nie wskazuje na ten wpis.',
    'Wyłącz konto': 'Osoba nie zaloguje się i nie dostanie nowych wizyt. Jej dawne wizyty, raporty i prowizje zostają, konto nie zajmuje miejsca w planie i można je znowu włączyć.',
    'Do archiwum': 'Ukrywa wpis z list i formularzy, ale zostawia historię (ruchy, wizyty, raporty). Z archiwum można go przywrócić.',
    'Zamknij salon': 'Salon znika z kalendarzy i formularzy, nie zajmuje miejsca w planie. Historia wizyt, magazyn i raporty zostają; salon można otworzyć ponownie.',
    'Usuń z salonu': 'Usługa znika z oferty tego salonu. Katalog sieci i dawne wizyty zostają bez zmian.',
    'Usuń dane (RODO)': 'Klient ma wizyty w historii, więc zamiast usunięcia jego dane osobowe są zanonimizowane: imię, telefon, e-mail i treść SMS-ów znikają, liczby w raportach zostają.',
};

export const hints = {
    demoBlocked: 'Konta i salony demo są chronione, żeby każdy odwiedzający mógł się nimi zalogować. Akcja jest widoczna, ale wyłączona; dane demo wracają co noc o 3:00.',
    reactivate: 'Przywraca logowanie i przyjmowanie wizyt. Włączone konto znowu zajmuje jedno miejsce w planie.',
    restoreProduct: 'Produkt wraca do list i formularzy magazynu z całą dotychczasową historią.',
    reopenSalon: 'Salon wraca do kalendarzy i formularzy i znowu zajmuje miejsce w planie.',
    seats: 'Plan ma limit aktywnych kont w zespole. Wyłączone konta się nie liczą; żeby dodać osobę ponad limit, zmień plan w Abonamencie.',
    salons: 'Plan ma limit otwartych salonów. Zamknięte salony się nie liczą.',
    smsUsage: 'Plan ma miesięczny limit części SMS (dłuższa wiadomość to kilka części). Licznik zeruje się pierwszego dnia miesiąca.',
    stockKinds: 'Dostawa dodaje towar. Sprzedaż odejmuje sprzedany produkt. Przesunięcie przenosi towar do innego salonu sieci. Inwentaryzacja ustawia stan na policzony i zapisuje różnicę jako korektę.',
    slotPicker: 'Pokazujemy tylko godziny, w których stylistka (albo którakolwiek, przy „Dowolna stylistka”) jest wolna przez cały czas usługi, w godzinach otwarcia salonu.',
} as const;
