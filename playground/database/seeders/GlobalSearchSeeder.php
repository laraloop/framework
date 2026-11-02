<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class GlobalSearchSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $posts = Post::where('user_id', $editor->id)->orderBy('id')->get();
        foreach ($posts as $index => $post) {
            $post->forceFill(['title' => sprintf('Search post %02d', $index + 1), 'description' => $index === 0 ? 'Unpublished draft, accessible through global search.' : 'Search demo: published and draft posts share the common query.'])->save();
        }
        foreach (range(1, 6) as $number) {
            Comment::create(['post_id' => $posts->first()->id, 'user_id' => $editor->id, 'body' => $number === 1 ? 'Search comment with a long title to review wrapping and readability in the command palette on compact screens' : sprintf('Search comment %02d', $number), 'slug' => $number === 1 ? 'needle-slug-only' : 'search-comment-'.$number, 'can_read' => true]);
        }
        Comment::create(['post_id' => $posts->first()->id, 'user_id' => $editor->id, 'body' => 'Private search comment', 'slug' => 'private-search', 'can_read' => false]);
        $foreign = Post::where('user_id', '!=', $editor->id)->firstOrFail();
        $foreign->forceFill(['title' => 'Foreign search post'])->save();
        Comment::create(['post_id' => $foreign->id, 'user_id' => $foreign->user_id, 'body' => 'Foreign search comment', 'slug' => 'foreign-search', 'can_read' => true]);
    }
}
