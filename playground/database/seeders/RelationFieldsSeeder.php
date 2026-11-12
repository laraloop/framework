<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class RelationFieldsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        BrowserEnvironment::assertUploadsIsolated();
        if (! User::where('email', 'editor@example.test')->exists()) {
            $this->call(FoundationSeeder::class);
        }
        $user = User::where('email', 'editor@example.test')->firstOrFail();
        $other = User::where('email', 'reader@example.test')->firstOrFail();
        $tags = [];
        foreach (['Design', 'Engineering', 'Research', 'Accessibility', 'Documentation', 'Testing'] as $name) {
            $tags[] = Tag::firstOrCreate(['user_id' => $user->id, 'name' => $name], ['description' => $name.' team', 'linkable' => $name !== 'Research']);
        }
        $legacy = Tag::firstOrCreate(['user_id' => $user->id, 'name' => 'Legacy'], ['description' => 'An existing selection outside the candidate list.', 'active' => false]);
        $private = Tag::firstOrCreate(['user_id' => $other->id, 'name' => 'Private team'], ['description' => 'Not shared with this user.']);
        $post = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'A Relation field review']);
        Storage::disk('post_media')->put('demo/relation.txt', 'Existing relation document.');
        $post->forceFill(['author_id' => $user->id, 'document' => 'demo/relation.txt'])->save();
        $post->tags()->sync([...array_map(fn (Tag $tag) => $tag->id, $tags), $legacy->id]);
        $unavailable = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'B Unavailable relation']);
        $unavailable->tags()->sync([$private->id]);
        Post::firstOrCreate(['user_id' => $user->id, 'title' => 'C Empty relation']);
        $single = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'D Single tag']);
        $single->tags()->sync([$tags[0]->id]);
    }
}
