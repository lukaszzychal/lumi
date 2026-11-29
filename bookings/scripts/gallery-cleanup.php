<?php
// Usuwa rezerwacje zrobione przez skrypt galerii (adresy gallery-*@example.com) razem z ich slotami.
global $wpdb;
$b = $wpdb->prefix . 'lumi_bookings';
$s = $wpdb->prefix . 'lumi_slots';
$ids = $wpdb->get_col("SELECT id FROM {$b} WHERE customer_email LIKE 'gallery-%@example.com'") ?: [];
foreach ($ids as $id) {
    $wpdb->query($wpdb->prepare("DELETE FROM {$s} WHERE booking_id = %d", $id));
    $wpdb->query($wpdb->prepare("DELETE FROM {$b} WHERE id = %d", $id));
}
echo 'usunięto rezerwacji galerii: ' . count($ids) . "\n";
