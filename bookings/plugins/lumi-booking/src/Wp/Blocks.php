<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

/** Rejestracja bloków wtyczki (katalog blocks/). */
final class Blocks
{
    public static function register(): void
    {
        add_action('init', static function (): void {
            foreach (['price-list', 'booking', 'cancel'] as $name) {
                $dir = dirname(__DIR__, 2) . '/blocks/' . $name;
                if (is_file($dir . '/block.json')) {
                    register_block_type($dir);
                }
            }
        });
    }
}
