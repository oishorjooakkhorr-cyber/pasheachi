<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests do not need the compiled CSS/JS. Without this, every page test
        // fails on a fresh clone until `npm run build` has been run.
        $this->withoutVite();
    }
}
