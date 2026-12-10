<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Vite manifest is not needed to test responses; the frontend has its own tests.
        $this->withoutVite();
    }
}
