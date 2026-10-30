<?php

declare(strict_types=1);

namespace App\Laraloop\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Details\Entries\Entry;

final class PostStatusEntry extends Entry
{
    public function type(): string
    {
        return 'app:post-status';
    }

    public function content(Model $record): array
    {
        $published = $this->resolveValue($record) === 'published';

        return ['label' => $published ? __('demo.published') : __('demo.draft'), 'published' => $published];
    }
}
