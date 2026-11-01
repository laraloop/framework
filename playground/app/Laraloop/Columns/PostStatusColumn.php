<?php

declare(strict_types=1);

namespace App\Laraloop\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Tables\Columns\Column;

class PostStatusColumn extends Column
{
    public function type(): string
    {
        return 'app:post-status-column';
    }

    public function cellData(Model $record): array
    {
        return ['text' => $record->getAttribute($this->key) === 'published' ? __('dashboard.published_label') : __('dashboard.draft')];
    }
}
