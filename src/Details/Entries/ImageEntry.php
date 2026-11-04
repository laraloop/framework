<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PreparesFileReadValues;
use Laraloop\Support\Concerns\PresentsImage;
use Laraloop\Uploads\StoredFilePresentation;

class ImageEntry extends Entry implements PreparesReadValues, StoredFilePresentation
{
    use PreparesFileReadValues;
    use PresentsImage;

    public function content(Model $record): array
    {
        return $this->imageContent($this->resolveValue($record), $record);
    }
}
