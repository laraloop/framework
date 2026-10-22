<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\BrowserEnvironment;
use Illuminate\Console\Command;

class FoundationDatabase extends Command
{
    protected $signature = 'foundation:database {--reset : Reset only the isolated browser database}';

    protected $description = 'Inspect the actual database, or reset the verified browser fixture.';

    public function handle(): int
    {
        if ($this->option('reset')) {
            BrowserEnvironment::assertIsolated();
            $this->callSilent('migrate:fresh', ['--force' => true]);
            $this->callSilent('db:seed', ['--class' => 'FoundationSeeder', '--force' => true]);
        }
        $this->line(json_encode(BrowserEnvironment::describe(), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
