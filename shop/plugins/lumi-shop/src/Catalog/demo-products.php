<?php
/**
 * Demo catalogue (fictional "Lumi" brand). Single source for the seeder; prices in PLN, gross.
 * `label` is the text printed on the drawn pack (word|detail).
 * `after` lists the salon services after which the product is recommended (used by the "after the visit" note).
 */

declare(strict_types=1);

return [
    ['sku' => 'LUMI-SH-COLOR', 'label' => 'Szampon|farbowane', 'name' => 'Szampon do włosów farbowanych', 'use' => 'Dwa razy w tygodniu, letnią wodą.', 'shape' => 'pump', 'tone' => '#b9693f',
        'variants' => [['sku' => 'LUMI-SH-COLOR-250', 'size' => '250 ml', 'ml' => 250, 'price' => '49'], ['sku' => 'LUMI-SH-COLOR-500', 'size' => '500 ml', 'ml' => 500, 'price' => '79']],
        'after' => ['koloryzacja', 'balayage'], 'inci' => 'Aqua, Coco-Glucoside, Glycerin, Panthenol, Parfum (przykładowy skład)'],
    ['sku' => 'LUMI-SH-COOL', 'label' => 'Szampon|blond', 'name' => 'Szampon chłodzący odcień blond', 'use' => 'Raz w tygodniu, 3 minuty na włosach.', 'shape' => 'pump', 'tone' => '#6f6480',
        'size' => '250 ml', 'ml' => 250, 'price' => '56', 'after' => ['balayage'], 'inci' => 'Aqua, Coco-Glucoside, CI 60730 (przykładowy skład)'],
    ['sku' => 'LUMI-CO-COLOR', 'label' => 'Odżywka|farbowane', 'name' => 'Odżywka do włosów farbowanych', 'use' => 'Po każdym myciu, od połowy długości.', 'shape' => 'tube', 'tone' => '#d8a283',
        'size' => '250 ml', 'ml' => 250, 'price' => '54', 'after' => ['koloryzacja', 'balayage'], 'inci' => 'Aqua, Cetearyl Alcohol, Glycerin (przykładowy skład)'],
    ['sku' => 'LUMI-MASK', 'label' => 'Maska|odbudowa', 'name' => 'Maska z keratyną i lipidami', 'use' => 'Raz w tygodniu, 10 minut pod ręcznikiem.', 'shape' => 'jar', 'tone' => '#8a4a2c',
        'size' => '200 ml', 'ml' => 200, 'price' => '69', 'after' => ['odbudowa'], 'inci' => 'Aqua, Hydrolyzed Keratin, Shea Butter (przykładowy skład)'],
    ['sku' => 'LUMI-OIL-ENDS', 'label' => 'Olejek|końcówki', 'name' => 'Olejek na końcówki', 'use' => 'Dwie krople na wilgotne końce.', 'shape' => 'drop', 'tone' => '#a8622a',
        'size' => '50 ml', 'ml' => 50, 'price' => '59', 'after' => ['balayage', 'odbudowa', 'strzyzenie-damskie'], 'inci' => 'Prunus Armeniaca Kernel Oil, Tocopherol (przykładowy skład)'],
    ['sku' => 'LUMI-MIST', 'label' => 'Mgiełka|ciepło', 'name' => 'Mgiełka chroniąca przed ciepłem', 'use' => 'Przed suszarką, z odległości dłoni.', 'shape' => 'spray', 'tone' => '#c98d72',
        'size' => '150 ml', 'ml' => 150, 'price' => '52', 'after' => ['strzyzenie-damskie'], 'inci' => 'Aqua, Panthenol, Glycerin (przykładowy skład)'],
    ['sku' => 'LUMI-PASTE', 'label' => 'Pasta|mat', 'name' => 'Matowa pasta do włosów', 'use' => 'Tyle co ziarnko grochu, na suche włosy.', 'shape' => 'jar', 'tone' => '#4b372c',
        'size' => '100 ml', 'ml' => 100, 'price' => '45', 'after' => ['strzyzenie-meskie'], 'inci' => 'Aqua, Cera Alba, Kaolin (przykładowy skład)'],
    ['sku' => 'LUMI-OIL-CUTICLE', 'label' => 'Olejek|skórki', 'name' => 'Olejek do skórek z pestek moreli', 'use' => 'Wieczorem, kropla na paznokieć.', 'shape' => 'drop', 'tone' => '#d08a4e',
        'size' => '10 ml', 'ml' => 10, 'price' => '29', 'after' => ['manicure'], 'inci' => 'Prunus Armeniaca Kernel Oil (przykładowy skład)'],
];
