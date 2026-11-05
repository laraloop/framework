<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class HasManyAssociationsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        if (! User::where('email', 'editor@example.test')->exists()) {
            $this->call(FoundationSeeder::class);
        }
        $user = User::where('email', 'editor@example.test')->firstOrFail();
        $first = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'G Associate review']);
        $second = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'H Association source']);
        Post::firstOrCreate(['user_id' => $user->id, 'title' => 'I Empty associations']);
        foreach (range(1, 24) as $number) {
            Note::unguarded(fn () => Note::firstOrCreate(['user_id' => $user->id, 'title' => sprintf('Association note %02d', $number)],
                ['post_id' => $number <= 2 ? $first->id : ($number % 2 === 0 ? $second->id : null)]));
            Comment::firstOrCreate(['slug' => sprintf('association-comment-%02d', $number)], [
                'user_id' => $user->id, 'post_id' => $number <= 2 ? $first->id : $second->id,
                'body' => sprintf('Association comment %02d', $number), 'approved' => true, 'can_read' => true,
            ]);
        }
    }
}
