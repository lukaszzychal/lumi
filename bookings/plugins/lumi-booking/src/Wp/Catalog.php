<?php

declare(strict_types=1);

namespace Lumi\Booking\Wp;

use Lumi\Booking\Domain\Service;
use Lumi\Booking\Domain\Staff;
use Lumi\Booking\Domain\WorkingSchedule;

/** Odczyt usług i osób z wpisów WordPressa do obiektów domeny. Identyfikator domeny = ID wpisu. */
final class Catalog
{
    public const SERVICE = 'lumi_service';
    public const STAFF = 'lumi_staff';

    public const META_DURATION = '_lumi_duration';
    public const META_BUFFER = '_lumi_buffer';
    public const META_PRICE = '_lumi_price';
    public const META_GROUP = '_lumi_group';
    public const META_SERVICES = '_lumi_services';
    public const META_ROLE = '_lumi_role';
    public const META_HOURS = '_lumi_hours';
    public const META_DAYS_OFF = '_lumi_days_off';

    public const GROUPS = ['Fryzjerstwo', 'Kolor', 'Beauty corner'];

    /** @return list<array{id:int,name:string,duration:int,buffer:int,price:string,group:string}> */
    public function serviceViews(): array
    {
        $out = [];
        foreach ($this->posts(self::SERVICE) as $post) {
            $out[] = [
                'id' => $post->ID,
                'name' => $post->post_title,
                'duration' => (int) get_post_meta($post->ID, self::META_DURATION, true),
                'buffer' => (int) get_post_meta($post->ID, self::META_BUFFER, true),
                'price' => (string) get_post_meta($post->ID, self::META_PRICE, true),
                'group' => (string) get_post_meta($post->ID, self::META_GROUP, true),
            ];
        }
        return $out;
    }

    public function service(int $id): ?Service
    {
        $post = get_post($id);
        if (!$post || $post->post_type !== self::SERVICE || $post->post_status !== 'publish') {
            return null;
        }
        $duration = (int) get_post_meta($id, self::META_DURATION, true);
        if ($duration < 1) {
            return null;
        }
        return new Service($id, $post->post_title, $duration, max(0, (int) get_post_meta($id, self::META_BUFFER, true)));
    }

    public function staff(int $id): ?Staff
    {
        $post = get_post($id);
        if (!$post || $post->post_type !== self::STAFF || $post->post_status !== 'publish') {
            return null;
        }
        $ids = get_post_meta($id, self::META_SERVICES, true);
        return new Staff($id, $post->post_title, array_values(array_map('intval', is_array($ids) ? $ids : [])));
    }

    /** @return list<Staff> osoby wykonujące usługę */
    public function staffForService(int $serviceId): array
    {
        $out = [];
        foreach ($this->posts(self::STAFF) as $post) {
            $staff = $this->staff($post->ID);
            if ($staff && in_array($serviceId, $staff->serviceIds, true)) {
                $out[] = $staff;
            }
        }
        return $out;
    }

    /** @return array{role:string} dane do wyświetlenia */
    public function staffView(int $id): array
    {
        return ['role' => (string) get_post_meta($id, self::META_ROLE, true)];
    }

    public function schedule(int $staffId): WorkingSchedule
    {
        $texts = get_post_meta($staffId, self::META_HOURS, true);
        $week = [];
        try {
            $week = HoursParser::parseWeek(is_array($texts) ? $texts : []);
        } catch (\InvalidArgumentException) {
            $week = []; // błędny zapis traktujemy jak brak godzin pracy (bezpieczniej niż zgadywać)
        }
        $off = [];
        try {
            $off = HoursParser::parseDaysOff((string) get_post_meta($staffId, self::META_DAYS_OFF, true));
        } catch (\InvalidArgumentException) {
            $off = [];
        }
        return new WorkingSchedule($week, $off, new \DateTimeZone('Europe/Warsaw'));
    }

    /** @return list<\WP_Post> */
    private function posts(string $type): array
    {
        return get_posts([
            'post_type' => $type,
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => ['menu_order' => 'ASC', 'title' => 'ASC'],
        ]);
    }
}
