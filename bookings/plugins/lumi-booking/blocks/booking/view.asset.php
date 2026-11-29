<?php
// Zależności modułu (bez kroku budowania): Interactivity API z WordPressa.
// Wersja z sumy pliku: zmiana view.js unieważnia cache przeglądarki.
return ['dependencies' => ['@wordpress/interactivity'], 'version' => substr(md5_file(__DIR__ . '/view.js') ?: '0', 0, 10)];
