<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class HasManyActionsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(BelongsToSeeder::class);
        $parent = Comment::where('slug', 'comment-01')->firstOrFail()->post;
        $parent->update(['status' => 'published', 'is_featured' => false]);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        Post::create(['user_id' => $editor->id, 'title' => 'Comments closed example', 'status' => 'published', 'is_featured' => true]);
    }
}
