<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    public function createApplication(): Application
    {
        $application = parent::createApplication();

        // Предохранитель: тесты чистят базу, поэтому запускаться они должны только на тестовой
        $database = (string) config('database.connections.pgsql.database');
        if (! str_contains($database, '_test')) {
            throw new RuntimeException("Тесты можно запускать только на тестовой базе, а указана {$database}");
        }

        return $application;
    }
}
