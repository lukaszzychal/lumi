<x-mail::message>
# Eksport wizyt jest gotowy

Dzień dobry, {{ $name }}.

Plik z wizytami z okresu {{ $export->period_from->format('d.m.Y') }}–{{ $export->period_to->format('d.m.Y') }} ma {{ $export->row_count }} wierszy. Pobierzesz go po zalogowaniu.

<x-mail::button :url="$url">
Przejdź do eksportów
</x-mail::button>

Lumi Cloud (demo)
</x-mail::message>
