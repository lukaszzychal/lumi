<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/**
 * Extra booking fields contributed by other plugins on the same site (e.g. a gift card code from the shop).
 * The booking plugin does not know what they mean; it shows them, passes their values on, and lets the owner
 * reject them before the booking (`lumi_booking_extras_errors`) or after it is saved (`lumi_booking_extras_apply`,
 * where an error rolls the booking back).
 */
final class Extras
{
    private const MAX_FIELDS = 3;

    /** @return list<array{name:string,label:string,hint:string,maxlength:int}> */
    public static function fields(): array
    {
        $fields = [];
        foreach ((array) apply_filters('lumi_booking_extra_fields', []) as $f) {
            $name = (string) ($f['name'] ?? '');
            if (preg_match('/^[a-z][a-z_]{0,29}$/', $name) !== 1 || in_array($name, ['name', 'phone', 'email', 'notes', 'consent', 'website'], true)) {
                continue;
            }
            $fields[] = [
                'name' => $name,
                'label' => (string) ($f['label'] ?? $name),
                'hint' => (string) ($f['hint'] ?? ''),
                'maxlength' => max(1, min(100, (int) ($f['maxlength'] ?? 100))),
            ];
            if (count($fields) === self::MAX_FIELDS) {
                break;
            }
        }
        return $fields;
    }

    /**
     * Values of the declared fields only, trimmed and cut to their length. Unknown keys are dropped.
     * @param array<string,mixed> $params request body
     * @return array<string,string>
     */
    public static function values(array $params): array
    {
        $given = is_array($params['extras'] ?? null) ? $params['extras'] : [];
        $values = [];
        foreach (self::fields() as $field) {
            $value = trim((string) (is_scalar($given[$field['name']] ?? null) ? $given[$field['name']] : ''));
            if ($value !== '') {
                $values[$field['name']] = mb_substr($value, 0, $field['maxlength']);
            }
        }
        return $values;
    }

    /**
     * @param array<string,string> $values
     * @param array<string,mixed> $service
     * @return array<string,string> field => message
     */
    public static function errors(array $values, array $service): array
    {
        $errors = apply_filters('lumi_booking_extras_errors', [], $values, $service);
        return is_array($errors) ? array_map('strval', $errors) : [];
    }

    /**
     * Runs after the booking is saved. A WP_Error means the booking must be rolled back.
     * @param array<string,string> $values
     * @param array<string,mixed> $row booking table row
     * @return list<string>|\WP_Error notes for the client
     */
    public static function apply(array $values, array $row): array|\WP_Error
    {
        if ($values === []) {
            return [];
        }
        $result = apply_filters('lumi_booking_extras_apply', [], $values, $row);
        if ($result instanceof \WP_Error) {
            return $result;
        }
        return array_values(array_map('strval', is_array($result) ? $result : []));
    }
}
