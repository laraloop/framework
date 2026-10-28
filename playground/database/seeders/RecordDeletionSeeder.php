<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Note;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;

class RecordDeletionSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        $this->call(FoundationSeeder::class);
        $editor = User::where('email', 'editor@example.test')->firstOrFail();
        foreach (range(1, 32) as $number) {
            Note::forceCreate(['user_id' => $editor->id, 'title' => sprintf('Review note %02d', $number), 'deleted_at' => $number % 2 === 0 ? now() : null]);
        }
        $reader = User::where('email', 'reader@example.test')->firstOrFail();
        Note::forceCreate(['user_id' => $reader->id, 'title' => 'Foreign note']);
        Note::forceCreate(['user_id' => $reader->id, 'title' => 'Foreign deleted note', 'deleted_at' => now()]);
    }
}
