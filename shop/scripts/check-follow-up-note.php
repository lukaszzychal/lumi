<?php
// Integration check: the thank-you e-mail after a balayage visit carries the shop's note with the set price,
// a visit with no note (e.g. occasion styling) gets the thank-you without it. Mail goes to Mailpit.
// Usage: docker compose run --rm -T -v "$PWD/scripts/check-follow-up-note.php":/tmp/c.php wpcli eval-file /tmp/c.php
use Lumi\Booking\Wp\{BookingStore, FollowUpJob, Schema};

global $wpdb;
Schema::maybeUpgrade();
$store = new BookingStore();
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$service = static fn (string $slug): int => (int) get_page_by_path($slug, OBJECT, 'lumi_service')->ID;
$make = static function (string $who, string $slug) use ($store, $now, $service, $wpdb): int {
    $end = $now->modify('-3 hours');
    $staff = (int) get_page_by_path('marta', OBJECT, 'lumi_staff')?->ID;
    $id = $store->insert(['staff_id' => $staff, 'service_id' => $service($slug), 'start' => $end->modify('-1 hour'), 'end' => $end,
        'name' => 'Anna', 'phone' => '+48 000 000 000', 'email' => "{$who}@example.com", 'notes' => ''])['id'];
    return $id;
};
// Visits of the demo data that ended recently are thanked too; mark them as done so only ours are sent.
$wpdb->query($wpdb->prepare('UPDATE ' . Schema::bookingsTable() . ' SET followup_utc = %s WHERE followup_utc IS NULL', $now->format('Y-m-d H:i:s')));
$stamp = $now->getTimestamp();
$ids = [$make("odbudowa-{$stamp}", 'gleboka-odbudowa-wlosa'), $make("upiecie-{$stamp}", 'stylizacja-okolicznosciowa-i-upiecia')];
$sent = (new FollowUpJob())->run();
WP_CLI::success("Thank-you e-mails sent: {$sent}; recipients odbudowa-{$stamp}@example.com, upiecie-{$stamp}@example.com");
foreach ($ids as $id) {
    $store->delete($id);
}
