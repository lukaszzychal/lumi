<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

/**
 * Polish test-mode hints at checkout with ready examples (the gateway's own text says "any expiry and CVC"
 * in English). Only the Stripe gateway's strings are touched, through the standard translation filters.
 */
final class TestModeCopy
{
    private const DOMAIN = 'woocommerce-gateway-stripe';

    /** Source string (as in the gateway) => Polish text with examples. */
    private const PHP_STRINGS = [
        '%1$sTest mode:%2$s use card %3$s4242 4242 4242 4242%4$s with any expiry and CVC. %5$sMore test cards%6$s.'
            => '%1$sTryb testowy:%2$s karta %3$s4242 4242 4242 4242%4$s, dowolna przyszła data ważności (np. 12/34) i dowolny CVC (np. 123). %5$sInne karty testowe%6$s.',
        'Use card %1$s4242 4242 4242 4242%2$s with any expiry and CVC. %3$sMore test cards%4$s.'
            => 'Karta %1$s4242 4242 4242 4242%2$s, dowolna przyszła data ważności (np. 12/34) i dowolny CVC (np. 123). %3$sInne karty testowe%4$s.',
        '%1$sTest mode:%2$s use any 6-digit number.'
            => '%1$sTryb testowy:%2$s wpisz dowolne 6 cyfr, np. 123456. Płatność potwierdzi się sama po kilku sekundach.',
        'Use any 6-digit number.'
            => 'Wpisz dowolne 6 cyfr, np. 123456. Płatność potwierdzi się sama po kilku sekundach.',
    ];

    // The BLIK field's own label ("BLIK Code") is a literal in the gateway, not translatable.
    private const JS_STRINGS = [
        'Test Mode' => 'Tryb testowy',
        'After submitting your order, please authorize the payment in your mobile banking application.' => 'Po złożeniu zamówienia zatwierdź płatność w aplikacji banku.',
        'Please enter a valid BLIK code' => 'Wpisz poprawny kod BLIK (6 cyfr).',
        'BLIK Code is invalid' => 'Kod BLIK jest niepoprawny.',
    ];

    public static function register(): void
    {
        add_filter('gettext_' . self::DOMAIN, static fn (string $translation, string $text): string => self::PHP_STRINGS[$text] ?? $translation, 10, 2);
        add_filter('pre_load_script_translations', [self::class, 'scriptTranslations'], 10, 4);
    }

    /**
     * Adds our strings to the gateway's script translations, keeping the language pack's own entries.
     * @param string|false|null $translations
     */
    public static function scriptTranslations($translations, $file, string $handle, string $domain)
    {
        if ($domain !== self::DOMAIN || $translations !== null) {
            return $translations;
        }
        $data = is_string($file) && is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        $data = is_array($data) ? $data : ['domain' => 'messages', 'locale_data' => ['messages' => ['' => ['domain' => 'messages', 'lang' => 'pl_PL']]]];
        $messages = &$data['locale_data'][array_key_first($data['locale_data'])];
        foreach (self::JS_STRINGS as $source => $polish) {
            $messages[$source] = [$polish];
        }
        return (string) wp_json_encode($data);
    }
}
