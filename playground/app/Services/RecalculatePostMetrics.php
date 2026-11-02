<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Post;

final class RecalculatePostMetrics
{
    public function run(Post $post): void
    {
        $words = preg_split('/\s+/u', trim((string) $post->getAttribute('description')), flags: PREG_SPLIT_NO_EMPTY);
        $post->setAttribute('word_count', count($words ?: []));
        $post->saveOrFail();
    }
}
