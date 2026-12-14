<x-mail::message>
# Kończy się {{ $level->product->name }}

Dzień dobry, {{ $name }}.

W salonie **{{ $level->salon->name }}** zostało **{{ $level->quantity }} {{ $level->product->unit }}** produktu {{ $level->product->brand }} {{ $level->product->name }}. Próg zamówienia to {{ $level->low_stock_threshold }} {{ $level->product->unit }}.

<x-mail::button :url="url('/magazyn?salon='.$level->salon_id)">
Otwórz magazyn
</x-mail::button>

Lumi Cloud (demo). Wiadomość trafia tylko do testowej skrzynki.
</x-mail::message>
