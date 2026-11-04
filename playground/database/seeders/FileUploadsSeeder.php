<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Post;
use App\Models\User;
use App\Support\BrowserEnvironment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class FileUploadsSeeder extends Seeder
{
    public function run(): void
    {
        BrowserEnvironment::assertIsolated();
        BrowserEnvironment::assertUploadsIsolated();
        if (! User::where('email', 'editor@example.test')->exists()) {
            $this->call(FoundationSeeder::class);
        }
        $user = User::where('email', 'editor@example.test')->firstOrFail();
        $post = Post::firstOrCreate(['user_id' => $user->id, 'title' => 'File and image review'], ['status' => 'published']);
        $disk = Storage::disk('post_media');
        $text = "A private document for the File and Image review.\n";
        $disk->put('demo/review.txt', $text);
        $image = imagecreatetruecolor(320, 180);
        imagefill($image, 0, 0, imagecolorallocate($image, 53, 112, 190));
        imagefilledrectangle($image, 180, 30, 285, 145, imagecolorallocate($image, 238, 185, 67));
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        $disk->put('demo/cover.png', $png);
        Attachment::firstOrCreate(['post_id' => $post->id, 'name' => 'File review attachment'], [
            'user_id' => $user->id, 'media_type' => 'upload-demo',
            'document' => 'demo/review.txt', 'document_name' => 'Review document.txt', 'document_size' => strlen($text), 'document_extension' => 'txt',
            'cover' => ['path' => 'demo/cover.png', 'originalName' => 'Review cover.png', 'size' => strlen($png), 'mimeType' => 'image/png', 'extension' => 'png'],
            'tags' => ['review', 'files'],
        ]);
        Attachment::firstOrCreate(['post_id' => $post->id, 'name' => 'Missing file example'], [
            'user_id' => $user->id, 'media_type' => 'upload-demo', 'document' => 'demo/missing.txt', 'document_name' => 'Missing document.txt',
        ]);
    }
}
