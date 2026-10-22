<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        // Run before Laravel sets up RefreshDatabase; never delete an existing cache.
        if ($app->configurationIsCached()) {
            throw new RuntimeException('Playground tests require uncached configuration. No database reset was performed.');
        }

        return $app;
    }
}
