<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Auth\EmailAddress;
use Minishlink\WebPush\VAPID;

/** WP-CLI: `wp lumi-client …`. */
final class Cli
{
    /**
     * Creates the demo accounts and visits relative to today (replaces earlier ones).
     *
     * @subcommand demo-data
     */
    public function demo_data(): void
    {
        $r = DemoData::run();
        \WP_CLI::success("Demo client visits: {$r['client_visits']} (upcoming: " . ($r['upcoming'] ? 'yes' : 'no') . "), salon history: {$r['history']}.");
    }

    /**
     * Gives or takes the owner role.
     *
     * ## OPTIONS
     *
     * <email>
     * : Account e-mail.
     *
     * [--remove]
     * : Take the role away.
     */
    public function owner(array $args, array $assoc): void
    {
        $email = EmailAddress::parse((string) ($args[0] ?? ''));
        if ($email === null) {
            \WP_CLI::error('Invalid e-mail.');
        }
        (new Accounts())->setOwner($email, !isset($assoc['remove']));
        \WP_CLI::success('Done.');
    }

    /**
     * Earns points for visits that ended (the same job runs hourly).
     *
     * @subcommand sync-points
     */
    public function sync_points(): void
    {
        \WP_CLI::success('Entries added: ' . HourlyJob::run());
    }

    /**
     * Prints a new VAPID key pair as .env lines (for server/make-env.sh). Keys are never stored in code.
     *
     * @subcommand vapid-keys
     */
    public function vapid_keys(): void
    {
        $keys = VAPID::createVapidKeys();
        \WP_CLI::line('LUMI_VAPID_PUBLIC_KEY=' . $keys['publicKey']);
        \WP_CLI::line('LUMI_VAPID_PRIVATE_KEY=' . $keys['privateKey']);
    }
}
