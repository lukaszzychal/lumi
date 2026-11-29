<?php
// Integration check of reminders on a real database (make reminders): due, too late, fresh, cancelled, overlapping runs.
use Lumi\Booking\Wp\{BookingStore, ReminderJob, Schema, Catalog};

global $wpdb;
$table = Schema::bookingsTable();
$store = new BookingStore();
$service = get_posts(['post_type' => Catalog::SERVICE, 'numberposts' => 1])[0]->ID;
$now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$mails = [];
$failNext = false;
add_filter('pre_wp_mail', static function ($null, array $atts) use (&$mails, &$failNext) {
    if (!str_ends_with((string) $atts['to'], '@reminder.invalid')) {
        return true; // other due visits of the demo data: swallow
    }
    if ($failNext) {
        return false;
    }
    $mails[] = $atts;
    return true;
}, 10, 2);
$make = static function (string $who, int $hours, int $bookedHoursAgo, string $status = 'confirmed') use ($store, $service, $now, $wpdb, $table): int {
    $start = $now->modify("+{$hours} hours");
    $id = $store->insert(['staff_id' => 999999, 'service_id' => $service, 'start' => $start, 'end' => $start->modify('+1 hour'),
        'name' => 'Test', 'phone' => '+48 000 000 000', 'email' => "{$who}@reminder.invalid", 'notes' => ''])['id'];
    $wpdb->update($table, ['created_utc' => $now->modify("-{$bookedHoursAgo} hours")->format('Y-m-d H:i:s'), 'status' => $status], ['id' => $id]);
    return $id;
};
$ids = [$make('due', 20, 72), $make('toolate', 10, 72), $make('toosoon', 30, 72), $make('fresh', 20, 1), $make('cancelled', 20, 72, 'cancelled')];
$failed = 0;
$check = static function (string $name, bool $ok) use (&$failed): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $name . "\n";
    $failed += $ok ? 0 : 1;
};
try {
    $failNext = true;
    (new ReminderJob())->run();
    $check('failed e-mail leaves the reminder to be retried', $wpdb->get_var("SELECT reminder_utc FROM {$table} WHERE id = {$ids[0]}") === null);
    $failNext = false;
    (new ReminderJob())->run();
    $check('only the due visit is reminded', array_column($mails, 'to') === ['due@reminder.invalid']);
    $check('e-mail has a cancellation link', str_contains((string) ($mails[0]['message'] ?? ''), '/odwolanie/?token='));
    (new ReminderJob())->run();
    $check('second run sends nothing', count($mails) === 1);
    $check('claim is exclusive', $store->claimReminder($ids[0], $now) === false);
    $check('cancelled visit cannot be claimed', $store->claimReminder($ids[4], $now) === false);
    $check('hourly job is scheduled', wp_next_scheduled(ReminderJob::HOOK) !== false);
} finally {
    foreach ($ids as $id) {
        $store->delete($id);
    }
}
exit($failed ? 1 : 0);
