<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\BrowserEnvironment;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BrowserEnvironmentTest extends TestCase
{
    public function test_reset_refuses_an_actual_external_sqlite_file_in_browser_environment(): void
    {
        $external = tempnam(sys_get_temp_dir(), 'laraloop-guard-');
        $this->assertNotFalse($external);
        $this->app['env'] = 'browser-testing';
        config(['database.connections.sqlite.database' => $external]);
        DB::purge('sqlite');

        try {
            $this->assertSame(realpath($external), BrowserEnvironment::describe()['database']);
            $this->expectException(RuntimeException::class);
            BrowserEnvironment::assertIsolated();
        } finally {
            DB::disconnect('sqlite');
            unlink($external);
        }
    }
}
