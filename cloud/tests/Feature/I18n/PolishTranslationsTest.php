<?php

declare(strict_types=1);

// Every framework message a user can see must have a Polish version; a missing one shows a raw key like "pagination.next".

it('translates every key of the framework file', function (string $file) {
    $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");

    foreach (array_keys($english) as $key) {
        expect(trans("{$file}.{$key}", [], 'pl'))->not->toBe("{$file}.{$key}");
    }
})->with(['pagination', 'auth', 'passwords']);

it('translates every validation rule the app uses', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS));
    $rules = collect(iterator_to_array($files, false))
        ->filter(fn (SplFileInfo $file) => $file->getExtension() === 'php')
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/'([a-z_]+)(?::[^']*)?'/", (string) file_get_contents($file->getPathname()), $m);

            return $m[1];
        })
        ->unique()
        ->filter(fn (string $rule) => array_key_exists($rule, require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php')))
        ->reject(fn (string $rule) => in_array($rule, ['custom', 'attributes', 'password'], true));

    expect($rules)->not->toBeEmpty();
    foreach ($rules as $rule) {
        expect(trans("validation.{$rule}", [], 'pl'))->not->toBe("validation.{$rule}", "validation.{$rule} has no Polish text");
    }
});

