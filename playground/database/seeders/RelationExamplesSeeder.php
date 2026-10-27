<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Add only missing demo records; never refresh existing manual values. */
class RelationExamplesSeeder extends Seeder
{
    public function run(): void
    {
        $editor = User::where('email', 'editor@example.test')->first()
            ?? throw new RuntimeException('The existing editor@example.test account is required.');
        $reader = User::where('email', 'reader@example.test')->first();
        DB::transaction(function () use ($editor, $reader): void {
            // Stable demo comment slugs retain the parent after a manual title/route-key edit.
            $parentId = Comment::where('slug', 'comment-01')->value('post_id');
            $parent = $parentId === null
                ? Post::firstOrCreate(['user_id' => $editor->id, 'title' => 'Detail example with a long record key for responsive navigation and readable actions on narrow screens'], ['status' => 'draft'])
                : Post::findOrFail($parentId);
            $emptyId = Comment::where('slug', 'other-parent')->value('post_id');
            $empty = $emptyId === null
                ? Post::firstOrCreate(['user_id' => $editor->id, 'title' => 'Empty relation example'])
                : Post::findOrFail($emptyId);
            if ($parent->user_id !== $editor->id || $empty->user_id !== $editor->id) {
                throw new RuntimeException('Demo comment identifiers belong to another owner; no data prepared.');
            }
            foreach (range(1, 31) as $number) {
                Comment::firstOrCreate(['slug' => sprintf('comment-%02d', $number)], ['post_id' => $parent->id, 'user_id' => $editor->id, 'body' => sprintf('Comment %02d', $number).($number === 1 ? ' — A longer comment that wraps naturally within the table without changing the surrounding layout.' : ''), 'approved' => true, 'can_read' => $number !== 2, 'created_at' => sprintf('2026-10-%02d 09:00:00', ($number % 27) + 1)]);
            }
            if ($reader !== null) {
                Comment::firstOrCreate(['slug' => 'outside-common-query'], ['post_id' => $parent->id, 'user_id' => $reader->id, 'body' => 'Outside child scope', 'approved' => true]);
            }
            Comment::firstOrCreate(['slug' => 'other-parent'], ['post_id' => $empty->id, 'user_id' => $editor->id, 'body' => 'Another parent comment', 'approved' => false]);
            Attachment::firstOrCreate(['post_id' => $parent->id, 'name' => 'Editorial notes.txt'], ['user_id' => $editor->id, 'media_type' => 'text/plain']);
            Attachment::firstOrCreate(['post_id' => $parent->id, 'name' => 'Reference image metadata'], ['user_id' => $editor->id, 'media_type' => 'image/png']);
        });
    }
}
