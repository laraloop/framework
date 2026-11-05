<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class HasOneRelationsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        if (! User::where('email', 'editor@example.test')->exists()) {
            $this->call(FoundationSeeder::class);
        }
        $with = User::firstOrCreate(['email' => 'profile-author@example.test'], [
            'name' => 'Avery Profile', 'password' => 'password', 'can_access_panel' => true,
            'can_view_posts' => true, 'can_manage_posts' => false,
        ]);
        User::firstOrCreate(['email' => 'empty-profile-author@example.test'], [
            'name' => 'Morgan Empty Profile', 'password' => 'password', 'can_access_panel' => true,
            'can_view_posts' => true, 'can_manage_posts' => false,
        ]);
        Profile::firstOrCreate(['user_id' => $with->id], [
            'job_title' => 'Editorial designer', 'bio' => 'A profile shared between the Author tab and the ordinary Profile resource.',
        ]);
    }
}
