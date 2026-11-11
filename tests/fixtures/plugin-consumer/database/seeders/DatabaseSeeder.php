<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('FIXTURE_PASSWORD');
        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set a local FIXTURE_PASSWORD before seeding.');
        }
        foreach (['admin', 'reader'] as $role) {
            User::query()->create(['name' => ucfirst($role), 'email' => $role.'@example.com', 'password' => $password]);
        }
        Post::query()->create([
            'title' => 'Paragraph demo',
            'body' => "First paragraph from the installed plugin.\n\nSecond paragraph keeps its line breaks. <em>This is plain text.</em>",
        ]);
    }
}
