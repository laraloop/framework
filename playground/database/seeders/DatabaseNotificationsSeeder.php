<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Laraloop\Panels\Demo\NotificationsPanel;
use App\Models\Post;
use App\Models\User;
use App\Notifications\PostPublished;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Laraloop\Notifications\Notification;

class DatabaseNotificationsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(DashboardWidgetsSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        $reader = User::where('email', 'reader@example.test')->firstOrFail();
        $post = Post::where('user_id', $editor->id)->firstOrFail();
        $editor->notify(new PostPublished('/notifications-demo/posts/'.$post->getRouteKey()));
        $editor->notifications()->firstOrFail()->forceFill(['created_at' => now()->subMinutes(2)])->save();
        for ($i = 1; $i <= 29; $i++) {
            $message = Notification::make(sprintf('Notification %02d', $i));
            match ($i % 4) {
                1 => $message->success(), 2 => $message->warning(), 3 => $message->error(), default => $message
            };
            if ($i === 1) {
                $message->description('A long notification stays readable in the Drawer. This is ordinary text, including <strong>literal markup</strong>, with enough detail to exercise wrapping on narrow screens without changing the layout of the underlying page.');
            } elseif ($i % 3 === 0) {
                $message->description('This notification is informative and does not navigate.');
            }
            if ($i === 2) {
                $message->url('https://laravel.com');
            }
            $message->database($editor, NotificationsPanel::class);
            $editor->notifications()->where('data->message', sprintf('Notification %02d', $i))->firstOrFail()
                ->forceFill(['created_at' => now()->subMinutes(2 + $i * 10), 'read_at' => $i % 4 === 0 ? now() : null])->save();
        }
        Notification::make('Reader notification')->database($reader, NotificationsPanel::class);
        $editor->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'host', 'data' => ['message' => 'Host-only notification']]);
    }
}
