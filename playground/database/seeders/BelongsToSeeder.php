<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class BelongsToSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(DetailRelationsSeeder::class);
        // This isolated lookup scenario needs candidates open to new comments.
        Post::query()->update(['is_featured' => false]);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $draft = Post::where('user_id', $editor->id)->where('title', 'Foundation post 01')->firstOrFail();
        Comment::create(['slug' => 'belongs-to-draft', 'user_id' => $editor->id, 'post_id' => $draft->id, 'body' => 'Linked to an existing draft', 'approved' => false]);
    }
}
