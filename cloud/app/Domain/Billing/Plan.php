<?php

declare(strict_types=1);

namespace App\Domain\Billing;

/**
 * Subscription plans. Limits are product rules, so they live here and nowhere else.
 */
enum Plan: string
{
    case Start = 'start';
    case Salon = 'salon';
    case Chain = 'siec';

    public function label(): string
    {
        return match ($this) {
            self::Start => 'Start',
            self::Salon => 'Salon',
            self::Chain => 'Sieć',
        };
    }

    public function limits(): PlanLimits
    {
        return match ($this) {
            self::Start => new PlanLimits(salons: 1, staff: 4, smsPerMonth: 100),
            self::Salon => new PlanLimits(salons: 2, staff: 12, smsPerMonth: 400),
            self::Chain => new PlanLimits(salons: 10, staff: 60, smsPerMonth: 2000),
        };
    }

    /** Monthly net price in grosze, shown on the billing screen; Stripe holds the real price objects. */
    public function monthlyPriceGrosze(): int
    {
        return match ($this) {
            self::Start => 9900,
            self::Salon => 24900,
            self::Chain => 69000,
        };
    }

    /** The refusal shown when the plan has no seat left; the copy lives next to the limits it explains. */
    public function staffLimitMessage(): string
    {
        return "Plan {$this->label()} pozwala na {$this->limits()->staff} aktywnych kont w zespole. Zmień plan albo wyłącz konto osoby, która już nie pracuje.";
    }

    public function tooSmallMessage(int $salons, int $staff): string
    {
        $limits = $this->limits();
        $salonWord = self::polishPlural($limits->salons, 'salon', 'salony', 'salonów');
        $staffWord = self::polishPlural($limits->staff, 'konto', 'konta', 'kont');

        return "Plan {$this->label()} pozwala na {$limits->salons} {$salonWord} i {$limits->staff} {$staffWord} w zespole, a teraz masz otwarte salony: {$salons} i aktywne konta: {$staff}. Zamknij salon albo wyłącz konta, zanim wybierzesz ten plan.";
    }

    public function salonLimitMessage(): string
    {
        return "Plan {$this->label()} pozwala na liczbę salonów: {$this->limits()->salons}, i ten limit jest już wykorzystany. Aby dodać kolejny salon, zmień plan w zakładce Abonament.";
    }

    private static function polishPlural(int $n, string $one, string $few, string $many): string
    {
        if ($n === 1) {
            return $one;
        }

        return in_array($n % 10, [2, 3, 4], true) && ! in_array($n % 100, [12, 13, 14], true) ? $few : $many;
    }
}
