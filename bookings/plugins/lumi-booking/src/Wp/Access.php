<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/**
 * Who may use the bookings panel: administrators (implicitly) and the public demo account, which can do nothing else.
 * Full contact details and notes stay with administrators, because anyone can log in with the demo account.
 */
final class Access
{
    public const MANAGE = 'lumi_manage_bookings';
    public const DEMO_ROLE = 'lumi_demo';
    public const DEMO_LOGIN = 'demo';

    public static function register(): void
    {
        add_filter('user_has_cap', static function (array $all): array {
            if (!empty($all['manage_options'])) {
                $all[self::MANAGE] = true;
            }
            return $all;
        });
    }

    public static function canManage(): bool
    {
        return current_user_can(self::MANAGE);
    }

    public static function canSeeFullContact(): bool
    {
        return current_user_can('manage_options');
    }

    /** Creates or refreshes the public demo account. The password is public on purpose (docs/DEMO-ACCESS.md). */
    public static function ensureDemoUser(string $password): int
    {
        remove_role(self::DEMO_ROLE);
        add_role(self::DEMO_ROLE, 'Konto demo (panel wizyt)', ['read' => true, self::MANAGE => true]);
        $user = ['user_login' => self::DEMO_LOGIN, 'user_email' => 'demo@lumi.example', 'display_name' => 'Konto demo', 'role' => self::DEMO_ROLE];
        $existing = get_user_by('login', self::DEMO_LOGIN);
        $id = $existing
            ? wp_update_user(['ID' => $existing->ID, 'user_pass' => $password] + $user)
            : wp_insert_user(['user_pass' => $password] + $user);
        if (is_wp_error($id)) {
            throw new \RuntimeException($id->get_error_message());
        }
        return (int) $id;
    }
}
