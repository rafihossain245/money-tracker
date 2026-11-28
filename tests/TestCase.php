<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** The tests wipe their database, so they refuse to start on any other. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.connections.mysql.database');

        if (! str_ends_with((string) $database, '_testing')) {
            throw new RuntimeException("Refusing to run tests against '{$database}'. Run: php artisan config:clear");
        }

        return $app;
    }
}
