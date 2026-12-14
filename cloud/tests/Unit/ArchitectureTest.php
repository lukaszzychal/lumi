<?php

arch('the domain is plain PHP without the framework')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'Laravel', 'Filament', 'Inertia', 'Stripe', 'App\Models', 'App\Http']);

arch('domain code declares strict types')
    ->expect('App\Domain')
    ->toUseStrictTypes();

arch('no debugging leftovers')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
