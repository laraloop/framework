<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PreparesFileReadValues;
use Laraloop\Support\Concerns\PresentsImage;
use Laraloop\Uploads\StoredFilePresentation;

class ImageColumn extends Column implements PreparesReadValues, StoredFilePresentation
{
    use PreparesFileReadValues;
    use PresentsImage;

    public function cellData(Model $record): array
    {
        return $this->imageContent($this->resolveValue($record), $record);
    }
}
