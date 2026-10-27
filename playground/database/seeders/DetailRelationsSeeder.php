<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class DetailRelationsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->sole();
        $reader = User::where('email', 'reader@example.test')->sole();
        $parent = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Detail example with a long record key for responsive navigation and readable actions on narrow screens', 'status' => 'draft']);
        $empty = Post::factory()->create(['user_id' => $editor->id, 'title' => 'Empty relation example']);
        foreach (range(1, 31) as $number) {
            Comment::create(['post_id' => $parent->id, 'user_id' => $editor->id, 'slug' => sprintf('comment-%02d', $number), 'body' => sprintf('Comment %02d', $number).($number === 1 ? ' — A longer comment that wraps naturally within the table without changing the surrounding layout.' : ''), 'approved' => true, 'can_read' => $number !== 2, 'created_at' => sprintf('2026-10-%02d 09:00:00', ($number % 27) + 1)]);
        }
        Comment::create(['post_id' => $parent->id, 'user_id' => $reader->id, 'slug' => 'outside-common-query', 'body' => 'Outside child scope', 'approved' => true]);
        Comment::create(['post_id' => $empty->id, 'user_id' => $editor->id, 'slug' => 'other-parent', 'body' => 'Another parent comment', 'approved' => false]);
        Attachment::create(['post_id' => $parent->id, 'user_id' => $editor->id, 'name' => 'Editorial notes.txt', 'media_type' => 'text/plain']);
        Attachment::create(['post_id' => $parent->id, 'user_id' => $editor->id, 'name' => 'Reference image metadata', 'media_type' => 'image/png']);
    }
}
