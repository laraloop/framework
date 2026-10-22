<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DatabaseIsolationTest extends TestCase
{
    public static function environments(): array
    {
        return ['inherited database settings' => [false], 'cached configuration' => [true]];
    }

    #[DataProvider('environments')]
    public function test_refresh_database_preserves_an_external_sqlite_sentinel(bool $cached): void
    {
        $directory = sys_get_temp_dir().'/laraloop-phpunit-'.bin2hex(random_bytes(8));
        mkdir($directory);
        $database = $directory.'/external.sqlite';
        $cache = $directory.'/config.php';
        $sentinel = new PDO('sqlite:'.$database);
        $sentinel->exec("CREATE TABLE sentinel (value TEXT); INSERT INTO sentinel VALUES ('preserve me')");
        $app = dirname(__DIR__, 2);
        $environment = [
            'APP_CONFIG_CACHE' => $cache,
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => $database,
            'DB_URL' => 'sqlite:///'.$database,
        ];

        try {
            if ($cached) {
                (new Process([PHP_BINARY, 'artisan', 'config:cache'], $app, $environment))->mustRun();
            }

            // This child runs the existing real persistence test, including RefreshDatabase.
            $environment['DB_CONNECTION'] = 'mysql';
            $process = new Process([
                PHP_BINARY, 'vendor/bin/phpunit', '--colors=never',
                '--filter', 'test_store_assigns_owner_ignores_foreign_attributes_and_saves_once',
            ], $app, $environment);
            $process->run();
            $output = $process->getOutput().$process->getErrorOutput();
            if ($cached) {
                $this->assertFalse($process->isSuccessful(), $output);
                $this->assertStringContainsString('Playground tests require uncached configuration.', $output);
            } else {
                $this->assertTrue($process->isSuccessful(), $output);
            }
            $this->assertSame(['sentinel'], $sentinel->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(PDO::FETCH_COLUMN));
            $this->assertSame('preserve me', $sentinel->query('SELECT value FROM sentinel')->fetchColumn());
        } finally {
            $sentinel = null;
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }
}
