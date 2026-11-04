<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class BelongsToManyRelationsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        if (! User::where('email', 'editor@example.test')->exists()) {
            $this->call(FoundationSeeder::class);
        }
        $user = User::where('email', 'editor@example.test')->firstOrFail();
        $tags = [];
        foreach (range(1, 24) as $number) {
            $tags[] = Tag::firstOrCreate(['user_id' => $user->id, 'name' => sprintf('Catalog tag %02d', $number)], ['description' => 'Candidate for the Attach dialog.']);
        }
        $first = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'D Attach review']);
        $second = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'E Shared tags']);
        $first->tags()->sync([$tags[0]->id, $tags[1]->id]);
        $second->tags()->sync([$tags[0]->id, $tags[2]->id]);
        Post::firstOrCreate(['user_id' => $user->id, 'title' => 'F Empty tags']);
    }
}
