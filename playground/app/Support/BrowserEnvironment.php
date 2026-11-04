<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class BrowserEnvironment
{
    /** @return array{environment:string,connection:string,database:string,configCached:bool,uploads:string} */
    public static function describe(): array
    {
        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        // Read SQLite's opened main file, rather than trusting an environment variable.
        if ($connection->getDriverName() === 'sqlite') {
            foreach ($connection->select('PRAGMA database_list') as $attached) {
                if ($attached->name === 'main') {
                    $database = $attached->file;
                }
            }
        }

        return ['environment' => app()->environment(), 'connection' => $connection->getDriverName(), 'database' => $database, 'configCached' => app()->configurationIsCached(), 'uploads' => config('filesystems.disks.post_media.root')];
    }

    public static function assertIsolated(): void
    {
        $actual = self::describe();
        $designated = realpath(base_path()).'/storage/framework/testing/browser.sqlite';
        $expected = realpath($designated);
        if ($actual['environment'] !== 'browser-testing' || $actual['connection'] !== 'sqlite' || $actual['configCached'] || $expected === false || $expected !== $designated || realpath($actual['database']) !== $expected || is_link(storage_path('framework/testing/browser.sqlite'))) {
            throw new RuntimeException('Refusing reset: this is not the isolated browser SQLite database.');
        }
    }

    public static function assertUploadsIsolated(): string
    {
        $designated = realpath(base_path()).'/storage/framework/testing/uploads';
        $root = config('filesystems.disks.post_media.root');
        if (! app()->environment('browser-testing') || app()->configurationIsCached() || config('filesystems.disks.post_media.driver') !== 'local' || $root !== $designated || realpath(dirname($designated)) !== dirname($designated) || is_link($designated)) {
            throw new RuntimeException('Refusing cleanup: this is not the isolated upload directory.');
        }
        if (! is_dir($designated) && ! mkdir($designated, 0755)) {
            throw new RuntimeException('Cannot create the isolated upload directory.');
        }
        if (realpath($designated) !== $designated) {
            throw new RuntimeException('Refusing cleanup: upload directory resolves outside its designated path.');
        }

        return $designated;
    }
}
