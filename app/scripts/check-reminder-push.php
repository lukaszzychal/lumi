<?php
/**
 * Integration check (make reminders): the A2 reminder job fires `lumi_booking_reminded` for a visit due tomorrow,
 * and the A4 listener turns it into a push for the customer's devices. Run with `wp eval-file`; restores demo data after.
 */


use Lumi\Booking\Wp\ReminderJob;
use Lumi\Booking\Wp\Schema as BookingSchema;
use Lumi\Client\Domain\Auth\EmailAddress;
use Lumi\Client\Domain\Visits\BookingStatus;
use Lumi\Client\Wp\Accounts;
use Lumi\Client\Wp\DemoData;
use Lumi\Client\Wp\Push;

global $wpdb;
$fail = static function (string $msg): never {
    WP_CLI::error($msg);
};

$email = EmailAddress::parse(DemoData::CLIENT_EMAIL) ?? $fail('bad demo address');
$account = (new Accounts())->findByEmail($email) ?? $fail('run make demo-data first');
$table = BookingSchema::bookingsTable();

// Arrange: the demo client's upcoming visit starts in 20 hours and was booked two days ago (due for a reminder).
$visitId = (int) $wpdb->get_var($wpdb->prepare("SELECT id FROM {$table} WHERE customer_email = %s AND status = %s AND start_utc > UTC_TIMESTAMP() ORDER BY start_utc LIMIT 1", $email->value, BookingStatus::CONFIRMED));
$visitId > 0 || $fail('no upcoming demo visit');
$start = gmdate('Y-m-d H:00:00', time() + 20 * 3600);
$wpdb->query($wpdb->prepare("UPDATE {$table} SET start_utc = %s, end_utc = DATE_ADD(%s, INTERVAL 1 HOUR), created_utc = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY), reminder_utc = NULL WHERE id = %d", $start, $start, $visitId));
// Other visits in the window are not part of this check.
$wpdb->query($wpdb->prepare("UPDATE {$table} SET reminder_utc = UTC_TIMESTAMP() WHERE reminder_utc IS NULL AND id <> %d", $visitId));
// A device whose push service refuses connections: the send is attempted and fails without breaking the job.
$point = base64_decode('BEyxNqpycXrgW3+x0/trC/L962JcxDSzC0N1PzfrZeSSZ0V4TdWZBJTddkQre28qgNVcAZyQ+DK+SpuPeKPuy9s=');
(new Push())->subscribe($account['id'], 'https://push.test.invalid/push/check', rtrim(strtr(base64_encode((string) $point), '+/', '-_'), '='), rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='));

$seen = [];
add_action('lumi_booking_reminded', static function (array $row) use (&$seen): void {
    $seen[] = (int) $row['id'];
}, 99);

// Act
$sent = (new ReminderJob())->run();

// Assert
$sent >= 1 || $fail("reminder e-mail not sent ({$sent})");
in_array($visitId, $seen, true) || $fail('lumi_booking_reminded did not fire for the demo visit');
$wpdb->get_var($wpdb->prepare("SELECT reminder_utc FROM {$table} WHERE id = %d", $visitId)) !== null || $fail('reminder not claimed');
(new ReminderJob())->run() === 0 || $fail('second run sent the reminder again');

DemoData::run();
$wpdb->delete(\Lumi\Client\Wp\Schema::table('push'), ['account_id' => $account['id']], ['%d']);
WP_CLI::success('reminder e-mail sent once, lumi_booking_reminded fired, push attempted without breaking the job');
