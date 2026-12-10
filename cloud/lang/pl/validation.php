<?php

// Polish validation messages for the rules this app uses. Feature-specific wording lives in the FormRequests.
return [
    'after_or_equal' => 'Data końcowa nie może być wcześniejsza niż początkowa.',
    'boolean' => 'Nieprawidłowa wartość.',
    'date' => 'Podaj poprawną datę.',
    'date_format' => 'Nieprawidłowy format (oczekiwany :format).',
    'different' => 'Wartości muszą się różnić.',
    'email' => 'To nie wygląda na adres e-mail.',
    'enum' => 'Wybierz jedną z opcji.',
    'in' => 'Wybierz jedną z opcji.',
    'integer' => 'Podaj liczbę całkowitą.',
    'max' => [
        'numeric' => 'Wartość może wynosić najwyżej :max.',
        'string' => 'Najwyżej :max znaków.',
    ],
    'min' => [
        'numeric' => 'Wartość musi wynosić co najmniej :min.',
        'string' => 'Co najmniej :min znaków.',
    ],
    'multiple_of' => 'Wartość musi być wielokrotnością :value.',
    'numeric' => 'Podaj liczbę.',
    'required' => 'To pole jest wymagane.',
    'required_if' => 'To pole jest wymagane.',
    'string' => 'Podaj tekst.',
    'unique' => 'Taka wartość już istnieje.',

    'custom' => [
        'client_id' => ['required' => 'Wybierz klientkę lub klienta.'],
        'stylist_id' => ['required' => 'Wybierz stylistkę.'],
        'salon_service_id' => ['required' => 'Wybierz usługę.'],
        'product_id' => ['required' => 'Wybierz produkt.'],
        'salon_id' => ['required' => 'Wybierz salon.'],
    ],

    'attributes' => [],
];
