<?php

declare(strict_types=1);

namespace Lumi\Shop\Wp;

use Lumi\Shop\Domain\Delivery\DeliveryMethod;
use Lumi\Shop\Domain\Delivery\DeliveryPrice;

/** WooCommerce shipping method "Paczkomat InPost". Loaded only after WooCommerce (see Delivery::register). */
final class ParcelLockerMethod extends \WC_Shipping_Method
{
    public function __construct(int $instance_id = 0)
    {
        $this->id = DeliveryMethod::ParcelLocker->value;
        $this->instance_id = absint($instance_id);
        $this->method_title = 'Paczkomat InPost';
        $this->method_description = 'Dostawa do wybranego paczkomatu (demo: bez nadawania przesyłek).';
        $this->supports = ['shipping-zones', 'instance-settings'];
        $this->instance_form_fields = [
            'title' => ['title' => 'Nazwa', 'type' => 'text', 'default' => 'Paczkomat InPost'],
        ];
        $this->init_settings();
        $this->title = (string) $this->get_option('title', 'Paczkomat InPost');
    }

    /** @param array<string,mixed> $package */
    public function calculate_shipping($package = []): void
    {
        $this->add_rate([
            'id' => $this->get_rate_id(),
            'label' => $this->title,
            'cost' => DeliveryPrice::for(DeliveryMethod::ParcelLocker, Delivery::goodsTotal($package)) / 100,
            'package' => $package,
        ]);
    }
}
