<?php
global $wpdb;
echo $wpdb->get_var("SELECT token FROM " . $wpdb->prefix . "lumi_bookings WHERE status='confirmed' LIMIT 1") . "\n";
