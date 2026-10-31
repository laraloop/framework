<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthenticationSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        // UI fixture only; real token delivery is qualified by HTTP tests with Notification fake.
        DB::table('password_reset_tokens')->insert([
            'email' => 'editor@example.test',
            'token' => Hash::make('authentication-demo-token'),
            'created_at' => now(),
        ]);
    }
}
