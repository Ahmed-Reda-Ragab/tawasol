<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Also migrate tests/Fixtures/migrations: tables for test-only models (e.g. a
     * workspace-owned fixture for the tenancy tests). Creating them inside a test
     * would break the wrapping transaction on MySQL, where DDL commits implicitly.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $app->make(Migrator::class)->path($app->basePath('tests/Fixtures/migrations'));

        return $app;
    }
}
