<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $editor = User::factory()->create(['name' => 'Editor', 'email' => 'editor@example.test']);
        $reader = User::factory()->create(['name' => 'Reader', 'email' => 'reader@example.test', 'can_manage_posts' => false]);
        User::factory()->create(['name' => 'Blocked', 'email' => 'blocked@example.test', 'can_access_panel' => false]);
        User::factory()->create(['name' => 'No resource', 'email' => 'no-resource@example.test', 'can_view_posts' => false]);
        User::factory()->create(['name' => 'Empty', 'email' => 'empty@example.test']);
        foreach (range(1, 30) as $number) {
            Post::factory()->create(['user_id' => $editor->id, 'title' => sprintf('Foundation post %02d', $number), 'status' => $number % 2 === 0 ? 'published' : 'draft', 'published_on' => $number % 2 === 0 ? '2026-10-22' : null, 'is_featured' => $number % 2 === 0,
                'keywords' => $number === 1 ? ['review', 'free words'] : ($number % 2 === 0 ? ['release'] : []),
                'published_at' => match ($number) {
                    1 => '2026-11-03 23:07:45',
                    3 => '2026-11-03 09:07:44',
                    4 => '2026-11-03 09:07:45',
                    5 => '2026-11-03 09:07:46',
                    default => null,
                },
                'opens_at' => match ($number) {
                    1 => '10:07:45', 3 => '10:07:00', 4 => '10:07:59',
                    5 => '10:08:00', 6 => '00:00:00', default => null,
                }, 'channels' => $number === 1 ? ['web', 'email', 'social', 'print', '0'] : ($number % 2 === 0 ? ['web', 'email'] : []), 'audiences' => $number === 1 ? ['readers', 'members', 'partners'] : ($number % 2 === 0 ? ['readers'] : null), ...($number <= 3 ? ['description' => 'First line
Second line', 'quantity' => [0, 2, 10][$number - 1], 'rating' => [null, 0, 1.3][$number - 1]] : [])]);
        }
        Post::factory()->create(['user_id' => $reader->id, 'title' => 'Read-only post', 'status' => 'published', 'published_on' => '2026-10-21', 'is_featured' => true]);
    }
}
