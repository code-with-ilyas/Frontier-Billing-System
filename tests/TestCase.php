<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must not depend on built frontend assets
        // (public/build/manifest.json), which only exist after
        // `npm run build`.
        $this->withoutVite();
    }
}
