<?php
/**
 * "After the visit" notes: what the salon recommends after each service (single source for the shop page,
 * the set discount and the after-visit e-mail). `service` is the slug of the booking plugin's service;
 * `name` completes the sentence "Jestem po …"; a note with `set` is sold as a set with `percent` off.
 */

declare(strict_types=1);

return [
    ['id' => 'balayage', 'service' => 'balayage-i-airtouch', 'name' => 'balayage', 'title' => 'Po balayage', 'by' => 'Marta',
        'skus' => ['LUMI-SH-COOL', 'LUMI-CO-COLOR', 'LUMI-OIL-ENDS'], 'set' => true, 'percent' => 10],
    ['id' => 'odbudowa', 'service' => 'gleboka-odbudowa-wlosa', 'name' => 'głębokiej odbudowie', 'title' => 'Po odbudowie', 'by' => 'Jakub',
        'skus' => ['LUMI-MASK', 'LUMI-OIL-ENDS'], 'set' => true, 'percent' => 10],
    ['id' => 'koloryzacja', 'service' => 'koloryzacja-jednolita-i-tonowanie', 'name' => 'koloryzacji', 'title' => 'Po koloryzacji', 'by' => 'Marta',
        'skus' => ['LUMI-SH-COLOR-250', 'LUMI-CO-COLOR'], 'set' => false, 'percent' => 0],
    ['id' => 'strzyzenie', 'service' => 'strzyzenie-damskie-z-modelowaniem', 'name' => 'strzyżeniu damskim', 'title' => 'Po strzyżeniu', 'by' => 'Marta',
        'skus' => ['LUMI-MIST', 'LUMI-OIL-ENDS'], 'set' => false, 'percent' => 0],
    ['id' => 'strzyzenie-meskie', 'service' => 'strzyzenie-meskie-i-stylizacja', 'name' => 'strzyżeniu męskim', 'title' => 'Po strzyżeniu męskim', 'by' => 'Jakub',
        'skus' => ['LUMI-PASTE'], 'set' => false, 'percent' => 0],
    ['id' => 'manicure', 'service' => 'manicure-hybrydowy', 'name' => 'manicure', 'title' => 'Po manicure', 'by' => 'Ola',
        'skus' => ['LUMI-OIL-CUTICLE'], 'set' => false, 'percent' => 0],
];
