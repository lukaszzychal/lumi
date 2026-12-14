<?php

declare(strict_types=1);

namespace Lumi\Client\Wp;

use Lumi\Client\Domain\Notifications\PushMessage;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** Web Push subscriptions per account and sending with VAPID keys from the environment (ADR 0005). */
final class Push
{
    public function subscribe(int $accountId, string $endpoint, string $p256dh, string $auth): void
    {
        global $wpdb;
        // REPLACE: the same browser re-subscribing (or moving to another account) keeps one row.
        $wpdb->replace(Schema::table('push'), [
            'account_id' => $accountId,
            'endpoint_hash' => hash('sha256', $endpoint),
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
            'created_utc' => Clock::db(Clock::now()),
        ], ['%d', '%s', '%s', '%s', '%s', '%s']);
    }

    public function unsubscribe(int $accountId, string $endpoint): void
    {
        global $wpdb;
        $wpdb->delete(Schema::table('push'), ['account_id' => $accountId, 'endpoint_hash' => hash('sha256', $endpoint)], ['%d', '%s']);
    }

    public function count(int $accountId): int
    {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . Schema::table('push') . ' WHERE account_id = %d', $accountId));
    }

    /** @return int devices that accepted the message */
    public function send(int $accountId, PushMessage $message): int
    {
        $vapid = Config::vapid();
        if ($vapid === null) {
            error_log('lumi-client: push skipped, VAPID keys are not configured');
            return 0;
        }
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . Schema::table('push') . ' WHERE account_id = %d', $accountId), ARRAY_A) ?: [];
        if ($rows === []) {
            return 0;
        }
        $auth = ['VAPID' => ['subject' => $vapid['subject'], 'publicKey' => $vapid['public'], 'privateKey' => $vapid['private']]];
        $push = new WebPush($auth, ['TTL' => 6 * 3600, 'urgency' => 'normal', 'topic' => self::topic($message->tag)]);
        $payload = (string) wp_json_encode($message->toArray());
        foreach ($rows as $row) {
            $push->queueNotification(Subscription::create([
                'endpoint' => (string) $row['endpoint'],
                'publicKey' => (string) $row['p256dh'],
                'authToken' => (string) $row['auth'],
                'contentEncoding' => 'aes128gcm',
            ]), $payload);
        }
        $delivered = 0;
        try {
            foreach ($push->flush() as $report) {
                if ($report->isSuccess()) {
                    $delivered++;
                    continue;
                }
                if ($report->isSubscriptionExpired()) {
                    $wpdb->delete(Schema::table('push'), ['endpoint_hash' => hash('sha256', $report->getEndpoint())], ['%s']);
                    continue;
                }
                error_log('lumi-client: push failed: ' . $report->getReason());
            }
        } catch (\Throwable $e) {
            // A broken subscription (e.g. keys a browser never issued) must not turn into a 500 for the visitor.
            error_log('lumi-client: push could not be sent: ' . $e->getMessage());
        }
        return $delivered;
    }

    /** The push "Topic" header allows up to 32 URL-safe characters; a newer message with the same topic replaces the older. */
    private static function topic(string $tag): string
    {
        return substr(preg_replace('/[^A-Za-z0-9_-]/', '', $tag) ?? '', 0, 32) ?: 'lumi';
    }
}
