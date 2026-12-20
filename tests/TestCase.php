<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $testPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testPassword = bin2hex(random_bytes(16));
    }
}
