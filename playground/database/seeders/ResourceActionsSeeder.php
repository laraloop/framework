<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class ResourceActionsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        Post::where('user_id', $editor->id)->delete();
        foreach (range(1, 31) as $number) {
            Post::factory()->create([
                'user_id' => $editor->id,
                'title' => sprintf('Action post %02d', $number),
                'status' => in_array($number, [2, 29], true) ? 'published' : 'draft',
                'is_featured' => in_array($number, [3, 28], true),
                'published_on' => $number % 2 === 0 ? '2026-10-22' : null,
            ]);
        }
        Post::factory()->create(['user_id' => $editor->id, 'title' => 'Outside action', 'status' => 'draft', 'is_featured' => false, 'published_on' => null]);
        $reader = User::where('email', 'reader@example.test')->firstOrFail();
        Post::factory()->create(['user_id' => $reader->id, 'title' => 'Action post foreign', 'status' => 'draft', 'is_featured' => false, 'published_on' => null]);
    }
}
