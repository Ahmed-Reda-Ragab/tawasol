<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fixtures\Tenancy\Note;

abstract class TestCase extends BaseTestCase
{
    /**
     * Also migrate tests/Fixtures/migrations: tables for test-only models (e.g. a
     * workspace-owned fixture for the tenancy tests). Creating them inside a test
     * would break the wrapping transaction on MySQL, where DDL commits implicitly.
     *
     * Fixture models that take part in polymorphic relations get their alias here.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $app->make(Migrator::class)->path($app->basePath('tests/Fixtures/migrations'));

        Relation::morphMap(['fixture_note' => Note::class]);

        return $app;
    }
}
