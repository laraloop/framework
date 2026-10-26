<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class ResponsiveShellSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ResourceActionsSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        foreach (range(32, 120) as $number) {
            Post::factory()->create(['user_id' => $editor->id, 'title' => sprintf('Volume post %03d', $number), 'status' => 'draft', 'is_featured' => false, 'published_on' => null]);
        }
    }
}
