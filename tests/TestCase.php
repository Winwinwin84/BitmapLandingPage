<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Assets are built at deploy time; tests do not need the Vite manifest.
        $this->withoutVite();
    }
}
