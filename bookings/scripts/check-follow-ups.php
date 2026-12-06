<?php
// Integration check of thank-you e-mails on a real database (make follow-ups): due, too early, too late, cancelled,
// failed sending, overlapping runs, and blocks added by other plugins through `lumi_mail_sections`.
use Lumi\Booking\Wp\{BookingStore, FollowUpJob, Schema, Catalog};

global $wpdb;
Schema::maybeUpgrade();
$table = Schema::bookingsTable();
$store = new BookingStore();
$service = get_posts(['post_type' => Catalog::SERVICE, 'numberposts' => 1])[0]->ID;
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$mails = [];
$failNext = false;
add_filter('pre_wp_mail', static function ($null, array $atts) use (&$mails, &$failNext) {
    if (!str_ends_with((string) $atts['to'], '@followup.invalid')) {
        return true; // other visits of the demo data: swallow
    }
    if ($failNext) {
        return false;
    }
    $mails[] = $atts;
    return true;
}, 10, 2);
add_filter('lumi_mail_sections', static fn (array $sections, string $kind): array => $kind !== 'follow_up' ? $sections : [...$sections,
    ['title' => 'Sekcja testowa', 'intro' => '', 'items' => [['Produkt <b>', 'opis']], 'link' => ['Zobacz', 'https://lumi.test/x']],
    ['title' => 'Zły link', 'intro' => '', 'items' => [], 'link' => ['Klik', 'javascript:alert(1)']],
], 10, 2);
$make = static function (string $who, int $endedHoursAgo, string $status = 'confirmed') use ($store, $service, $now, $wpdb, $table): int {
    $end = $now->modify("-{$endedHoursAgo} hours");
    $id = $store->insert(['staff_id' => 999999, 'service_id' => $service, 'start' => $end->modify('-1 hour'), 'end' => $end,
        'name' => 'Test', 'phone' => '+48 000 000 000', 'email' => "{$who}@followup.invalid", 'notes' => ''])['id'];
    $wpdb->update($table, ['status' => $status], ['id' => $id]);
    return $id;
};
$ids = [$make('due', 3), $make('toosoon', 1), $make('toolate', 50), $make('cancelled', 3, 'cancelled')];
$failed = 0;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
};
try {
    $check('schema has the follow-up column', (bool) $wpdb->get_var("SHOW COLUMNS FROM {$table} LIKE 'followup_utc'"));
    $failNext = true;
    (new FollowUpJob())->run();
    $check('failed e-mail leaves the thank-you to be retried', $wpdb->get_var("SELECT followup_utc FROM {$table} WHERE id = {$ids[0]}") === null);
    $failNext = false;
    (new FollowUpJob())->run();
    $check('only the due visit is thanked', array_column($mails, 'to') === ['due@followup.invalid']);
    $body = (string) ($mails[0]['message'] ?? '');
    $check('e-mail invites to book again', str_contains($body, '/rezerwacja/'));
    $check('section from another plugin is included and escaped', str_contains($body, 'Sekcja testowa') && str_contains($body, 'Produkt &lt;b&gt;'));
    $check('section with a non-web link is dropped', !str_contains($body, 'Zły link') && !str_contains($body, 'javascript:'));
    (new FollowUpJob())->run();
    $check('second run sends nothing', count($mails) === 1);
    $check('claim is exclusive', $store->claimFollowUp($ids[0], $now) === false);
    $check('cancelled visit cannot be claimed', $store->claimFollowUp($ids[3], $now) === false);
    $check('hourly job is scheduled', wp_next_scheduled(FollowUpJob::HOOK) !== false);
} finally {
    foreach ($ids as $id) {
        $store->delete($id);
    }
}
exit($failed ? 1 : 0);
