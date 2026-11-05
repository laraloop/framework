<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Laraloop\Panels\Demo\NotificationsPanel;
use App\Models\Comment;
use App\Models\Note;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;
use Laraloop\Notifications\Notification;

class PlaygroundDemoSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $editor->forceFill(['company' => 'Playground Studio', 'locale' => 'en'])->save();
        // One shared dataset covers current/previous periods, nulls, zero and executable Operations.
        foreach (Post::where('user_id', $editor->id)->orderBy('id')->get() as $index => $post) {
            $date = today()->subDays($index < 15 ? $index : 30 + ($index - 15) * 3)->setHour(12);
            $post->forceFill(['title' => sprintf('Playground post %02d', $index + 1),
                'keywords' => $index % 2 === 0 ? ['review', 'Playground'] : ['release'],
                'description' => 'Clear words for the shared Playground demo.',
                'quantity' => $index % 7 === 0 ? null : $index % 6,
                'rating' => $index % 5 === 0 ? null : $index % 5,
                'published_on' => $post->status === 'published' ? $date->toDateString() : null,
                'created_at' => $date, 'updated_at' => $date])->save();
        }
        $this->call(RelationExamplesSeeder::class);
        $this->call(FileUploadsSeeder::class);
        $this->call(RelationFieldsSeeder::class);
        $this->call(BelongsToManyRelationsSeeder::class);
        $this->call(HasManyAssociationsSeeder::class);
        $this->call(HasOneRelationsSeeder::class);
        $parent = Comment::where('slug', 'comment-01')->firstOrFail()->post;
        Comment::where('post_id', $parent->id)->whereIn('slug', ['comment-03', 'comment-04'])->update(['approved' => false]);
        // A genuinely empty relation remains available beside the populated example.
        Post::factory()->create(['user_id' => $editor->id, 'title' => 'Playground empty relations', 'description' => 'An empty related table example.']);
        foreach (range(1, 8) as $number) {
            Note::forceCreate(['user_id' => $editor->id, 'post_id' => $parent->id,
                'title' => sprintf('Playground note %02d', $number), 'deleted_at' => $number % 3 === 0 ? now() : null]);
        }
        $post = Post::where('user_id', $editor->id)->orderBy('id')->firstOrFail();
        foreach (range(1, 6) as $number) {
            $title = sprintf('Playground notification %02d', $number);
            Notification::make($title)->description('Open the shared post from this Panel.')
                ->url('/notifications-demo/posts/'.$post->getRouteKey())->database($editor, NotificationsPanel::class);
            $editor->notifications()->where('data->message', $title)->firstOrFail()
                ->forceFill(['created_at' => now()->subMinutes($number), 'read_at' => $number % 2 === 0 ? now() : null])->save();
        }
    }
}
