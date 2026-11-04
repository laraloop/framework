<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsImage;
use Laraloop\Uploads\StoredFilePresentation;

class ImageEntry extends Entry implements StoredFilePresentation
{
    use PresentsImage;

    public function content(Model $record): array
    {
        return $this->imageContent($this->resolveValue($record), $record);
    }
}
