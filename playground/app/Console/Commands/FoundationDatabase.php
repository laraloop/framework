<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\BrowserEnvironment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FoundationDatabase extends Command
{
    protected $signature = 'foundation:database {--reset : Reset only the isolated browser database} {--seeder=FoundationSeeder : Approved browser scenario}';

    protected $description = 'Inspect the actual database, or reset the verified browser fixture.';

    public function handle(): int
    {
        if ($this->option('reset')) {
            $seeder = $this->option('seeder');
            if (! in_array($seeder, ['PlaygroundDemoSeeder', 'GlobalSearchSeeder', 'OperationsSeeder', 'DatabaseNotificationsSeeder', 'DashboardWidgetsSeeder', 'AccountSettingsSeeder', 'AuthenticationSeeder', 'FoundationSeeder', 'TableQuerySeeder', 'ResourceActionsSeeder', 'ResponsiveShellSeeder', 'DetailRelationsSeeder', 'BelongsToSeeder', 'HasManyActionsSeeder', 'RecordDeletionSeeder', 'RelatedTablesSeeder', 'FileUploadsSeeder', 'RelationFieldsSeeder', 'BelongsToManyRelationsSeeder', 'HasManyAssociationsSeeder', 'HasOneRelationsSeeder'], true)) {
                $this->error('Unknown browser seeder.');

                return self::FAILURE;
            }
            BrowserEnvironment::assertIsolated();
            $uploads = BrowserEnvironment::assertUploadsIsolated();
            File::cleanDirectory($uploads);
            $this->callSilent('migrate:fresh', ['--force' => true]);
            $this->callSilent('db:seed', ['--class' => $seeder, '--force' => true]);
        }
        $this->line(json_encode(BrowserEnvironment::describe(), JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
