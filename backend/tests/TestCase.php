<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Guard de preservación (D024): los tests NUNCA deben ejecutarse contra la
        // base de datos principal. El contenedor exporta DB_CONNECTION=pgsql como env
        // real; phpunit.xml fuerza sqlite :memory:, y aquí lo verificamos para que un
        // futuro cambio de configuración falle de forma explícita y temprana.
        $connection = config('database.default');
        if ($connection !== 'sqlite') {
            $this->fail(
                "Tests must run against sqlite (in-memory), got connection '{$connection}'. " .
                'Check phpunit.xml force="true" env vars — the Docker container exports pgsql vars.'
            );
        }
    }
}
