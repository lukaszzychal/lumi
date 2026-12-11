<x-mail::message>
# Do zobaczenia {{ $visit->starts_at->timezone('Europe/Warsaw')->format('d.m.Y') }}

Dzień dobry, {{ $visit->client->first_name }}.

Zapisaliśmy wizytę w salonie **{{ $visit->salon->name }}**:

<x-mail::table>
| | |
|:--|:--|
| Usługa | {{ $visit->service->name }} |
| Termin | {{ $visit->starts_at->timezone('Europe/Warsaw')->format('d.m.Y, H:i') }}–{{ $visit->ends_at->timezone('Europe/Warsaw')->format('H:i') }} |
| Stylistka | {{ $visit->stylist->name }} |
| Adres | {{ $visit->salon->street }}, {{ $visit->salon->city }} |
</x-mail::table>

Zmiana terminu lub odwołanie: zadzwoń pod {{ $visit->salon->phoneNumber()->display() }}.

{{ $visit->salon->name }}
</x-mail::message>
