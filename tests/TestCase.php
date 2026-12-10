<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The pages are answered without a built front (public/build); the Inertia page object is what is checked.
        $this->withoutVite();
    }
}
