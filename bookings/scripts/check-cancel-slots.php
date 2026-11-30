<?php
// Sprawdza spójność po odwołaniu z panelu: odwołane wizyty nie mogą mieć zajętych slotów, a potwierdzone muszą.
global $wpdb;
$b = $wpdb->prefix . 'lumi_bookings';
$s = $wpdb->prefix . 'lumi_slots';
$cancelled = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$b} WHERE status='cancelled' AND customer_email LIKE 'demo%@example.invalid'");
$orphans = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$s} sl JOIN {$b} bk ON bk.id = sl.booking_id WHERE bk.status='cancelled'");
$confirmedWithout = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$b} bk WHERE bk.status='confirmed' AND NOT EXISTS (SELECT 1 FROM {$s} sl WHERE sl.booking_id = bk.id)");
echo "odwołanych: $cancelled, slotów odwołanych wizyt (ma być 0): $orphans, potwierdzonych bez slotów (ma być 0): $confirmedWithout\n";
