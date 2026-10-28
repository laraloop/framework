<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class RelatedTablesSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(RecordDeletionSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $reader = User::where('email', 'reader@example.test')->firstOrFail();
        $readerParent = Post::where('user_id', $reader->id)->firstOrFail();
        Note::forceCreate(['post_id' => $readerParent->id, 'user_id' => $reader->id, 'title' => 'Denied related note']);
        foreach (['Related review A', 'Related review B', 'Related empty'] as $title) {
            $parent = Post::factory()->create(['user_id' => $editor->id, 'title' => $title, 'status' => 'published', 'is_featured' => false]);
            if ($title === 'Related empty') {
                continue;
            }
            $letter = substr($title, -1);
            foreach (range(1, 32) as $number) {
                Comment::forceCreate(['post_id' => $parent->id, 'user_id' => $editor->id,
                    'slug' => sprintf('related-%s-%02d', strtolower($letter), $number),
                    'body' => sprintf('%s Review comment %02d', $letter, $number), 'approved' => $number % 2 === 0, 'can_read' => true]);
                Note::forceCreate(['post_id' => $parent->id, 'user_id' => $editor->id,
                    'title' => sprintf('%s Related note %02d', $letter, $number), 'deleted_at' => $number % 2 === 0 ? now() : null]);
            }
            $reader = User::where('email', 'reader@example.test')->firstOrFail();
            Comment::forceCreate(['post_id' => $parent->id, 'user_id' => $reader->id, 'slug' => 'foreign-'.$letter, 'body' => 'Foreign comment', 'approved' => true, 'can_read' => true]);
            Note::forceCreate(['post_id' => $parent->id, 'user_id' => $reader->id, 'title' => 'Foreign related note']);
        }
    }
}
