<?php
// Sprawdza endpoint panelu jako administrator oraz odmowę dla gościa (uruchom: make wp ARGS="eval-file /var/www/html/wp-content/plugins/lumi-booking/../../../scripts/..." lub kopiuj).
wp_set_current_user(1);
$req = new WP_REST_Request('GET', '/lumi/v1/admin/overview');
$req->set_param('from', '2026-11-09');
$req->set_param('days', 7);
$r = rest_do_request($req);
$d = $r->get_data();
echo "admin: status {$r->get_status()}, wizyt " . count($d['bookings'] ?? []) . ', osoby ' . implode(',', array_column($d['staff'] ?? [], 'name')) . "\n";
echo 'przykład: ' . json_encode($d['bookings'][0] ?? null, JSON_UNESCAPED_UNICODE) . "\n";
echo 'godziny pracy pierwszej osoby: ' . json_encode($d['staff'][0]['workMinutes'] ?? null) . "\n";
wp_set_current_user(0);
$g = rest_do_request(new WP_REST_Request('GET', '/lumi/v1/admin/overview'));
echo "gość: status {$g->get_status()}\n";
