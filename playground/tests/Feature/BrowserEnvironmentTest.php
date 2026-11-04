<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\BrowserEnvironment;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class BrowserEnvironmentTest extends TestCase
{
    public function test_unknown_seeder_is_rejected_before_any_reset(): void
    {
        $this->artisan('foundation:database', ['--reset' => true, '--seeder' => 'UnknownSeeder'])
            ->expectsOutput('Unknown browser seeder.')->assertFailed();
    }

    public function test_table_query_seeder_does_not_bypass_database_guard(): void
    {
        $this->expectException(RuntimeException::class);
        $this->artisan('foundation:database', ['--reset' => true, '--seeder' => 'TableQuerySeeder'])->run();
    }

    public function test_action_seeder_does_not_bypass_database_guard(): void
    {
        $this->expectException(RuntimeException::class);
        $this->artisan('foundation:database', ['--reset' => true, '--seeder' => 'ResourceActionsSeeder'])->run();
    }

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

    public function test_upload_guard_rejects_manual_root_even_in_browser_environment(): void
    {
        $this->app['env'] = 'browser-testing';
        config(['filesystems.disks.post_media.root' => storage_path('app/private/post-media')]);
        $this->expectException(RuntimeException::class);
        BrowserEnvironment::assertUploadsIsolated();
    }

    public function test_file_upload_seeder_does_not_bypass_database_guard(): void
    {
        $this->expectException(RuntimeException::class);
        $this->artisan('foundation:database', ['--reset' => true, '--seeder' => 'FileUploadsSeeder'])->run();
    }
}
