<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class OperationsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $posts = Post::where('user_id', $editor->id)->orderBy('id')->get();
        foreach ($posts as $index => $post) {
            $post->forceFill(['title' => sprintf('Operation post %02d', $index + 1), 'description' => 'Clear words for the operations demo.', 'word_count' => null])->save();
        }
    }
}
