<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DashboardWidgetsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $days = [1, 2, 4, 6, 8, 10, 12, 13, 2, 4, 16, 18, 20, 22, 24, 26, 27, 28, 35, 40, 50, 60, 70, 80, 100, 110, 130, 150, 170, 190];
        $today = CarbonImmutable::today(config('app.timezone'));
        foreach (Post::where('user_id', $editor->id)->orderBy('id')->get() as $index => $post) {
            $post->forceFill(['title' => sprintf('Dashboard post %02d', $index + 1), 'quantity' => $index < 10 ? 2 : ($index < 18 ? 3 : 4), 'rating' => $index % 3 === 0 ? null : ($index % 5 + 1), 'created_at' => $today->subDays($days[$index])->setHour(12), 'updated_at' => $today->subDays($days[$index])->setHour(12)])->save();
        }
    }
}
