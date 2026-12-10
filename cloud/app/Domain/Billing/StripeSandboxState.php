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

    public function explanation(): string
    {
        return match ($this) {
            self::Ready => 'Płatności działają w trybie testowym Stripe. Prawdziwe pieniądze nie są pobierane.',
            self::NotConfigured => 'Sandbox płatności nie jest skonfigurowany: brak testowych kluczy Stripe. Plan i limity działają bez niego.',
            self::Incomplete => 'Sandbox płatności nie jest skonfigurowany: brakuje jednego z testowych kluczy Stripe.',
            self::RefusedLiveKey => 'Płatności są wyłączone: podano klucz Stripe spoza trybu testowego. To demo przyjmuje tylko klucze testowe.',
        };
    }
}
