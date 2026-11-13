<?php
wp_set_current_user(1);
$req = new WP_REST_Request('GET', '/lumi/v1/admin/overview');
$req->set_param('from', '2026-13-45');
try {
    $r = rest_do_request($req);
    echo 'status ' . $r->get_status() . "\n";
} catch (Throwable $e) {
    echo 'WYJATEK: ' . get_class($e) . ': ' . $e->getMessage() . "\n";
}
