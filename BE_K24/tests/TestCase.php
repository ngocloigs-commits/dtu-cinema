<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']['database.connections.'.$app['config']['database.default']];
        if (($connection['driver'] ?? null) !== 'sqlite' || ($connection['database'] ?? null) !== ':memory:') {
            throw new \RuntimeException('Tests require an isolated in-memory SQLite database.');
        }
        Http::preventStrayRequests();
        Mail::fake();
        Bus::fake();
        Queue::fake();

        return $app;
    }
}
