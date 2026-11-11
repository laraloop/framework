<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Read the effective Laravel connection before any isolated migration or seeding.
Artisan::command('fixture:environment', function (): void {
    $this->line(json_encode([
        'environment' => app()->environment(),
        'driver' => DB::connection()->getDriverName(),
        'database' => DB::connection()->getDatabaseName(),
        'base' => base_path(),
    ], JSON_THROW_ON_ERROR));
});
