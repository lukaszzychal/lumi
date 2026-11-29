<?php
/**
 * Plugin Name: Lumi dev mail (Mailpit)
 * Description: Tylko środowisko lokalne: wszystkie maile WordPressa trafiają do Mailpit (http://localhost:8025), nic nie wychodzi na zewnątrz.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

add_action('phpmailer_init', static function ($mailer): void {
    $mailer->isSMTP();
    $mailer->Host = 'mailpit';
    $mailer->Port = 1025;
    $mailer->SMTPAuth = false;
    $mailer->SMTPAutoTLS = false;
});
add_filter('wp_mail_from', static fn (): string => 'salon@lumi.example');
add_filter('wp_mail_from_name', static fn (): string => 'Studio Lumi (demo)');
