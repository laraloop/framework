<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class AccountSettingsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        User::where('email', 'editor@example.test')->firstOrFail()->forceFill(['company' => 'Example Studio', 'locale' => null])->save();
    }
}
