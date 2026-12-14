<?php

declare(strict_types=1);

namespace App\Domain\Billing;

enum StripeSandboxState: string
{
    case Ready = 'ready';
    case NotConfigured = 'not_configured';
    case Incomplete = 'incomplete';
    case RefusedLiveKey = 'refused_live_key';

    public function isReady(): bool
    {
        return $this === self::Ready;
    }

    /** For the salon owner: can she try a plan change in this demo? Plain words, no configuration terms. */
    public function forOwner(): string
    {
        return match ($this) {
            self::Ready => 'Płatność możesz przetestować: „Opłać ten plan” albo „Wybierz ten plan” otwiera testową stronę płatności Stripe. Mniejszy plan jest dostępny dopiero wtedy, gdy salony i zespół mieszczą się w jego limitach. Nic nie zostanie pobrane z prawdziwej karty.',
            self::NotConfigured, self::Incomplete => 'Zmiana planu jest w tym demo wyłączona; plan i limity działają normalnie.',
            self::RefusedLiveKey => 'Zmiana planu jest wyłączona: to demo przyjmuje tylko testowe płatności.',
        };
    }

    /** A short note for whoever runs the demo, shown under the owner's message; null when nothing needs doing. */
    public function forAdmin(): ?string
    {
        return match ($this) {
            self::Ready => null,
            self::NotConfigured => 'Dla administratora: płatności testowe włączają klucze testowe Stripe (pk_test_, sk_test_) w pliku .env; instrukcja w README, „Płatności testowe”.',
            self::Incomplete => 'Dla administratora: w .env brakuje jednego z kluczy testowych Stripe (STRIPE_KEY albo STRIPE_SECRET).',
            self::RefusedLiveKey => 'Dla administratora: w .env jest klucz Stripe spoza trybu testowego; aplikacja go odrzuca. Użyj kluczy pk_test_ i sk_test_.',
        };
    }
}
