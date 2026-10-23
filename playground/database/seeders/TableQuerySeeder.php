<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class TableQuerySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        Post::where('user_id', $editor->id)->delete();
        foreach (range(1, 26) as $number) {
            Post::factory()->create([
                'user_id' => $editor->id,
                'title' => $number <= 2 ? 'Atlas duplicate' : sprintf('Atlas post %02d', $number),
                'status' => $number % 3 === 0 ? 'draft' : 'published',
                'is_featured' => $number % 2 === 0,
                'published_on' => [null, '2026-10-19', '2026-10-20', '2026-10-22', '2026-10-23'][$number % 5],
            ]);
        }
        Post::factory()->create(['user_id' => $editor->id, 'title' => 'Outside search', 'status' => 'draft', 'is_featured' => false, 'published_on' => null]);
        $reader = User::where('email', 'reader@example.test')->firstOrFail();
        Post::factory()->create(['user_id' => $reader->id, 'title' => 'Atlas duplicate', 'status' => 'published', 'is_featured' => true, 'published_on' => '2026-10-22']);
    }
}
