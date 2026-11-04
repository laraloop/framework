<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Support\Concerns\PresentsImage;

class ImageColumn extends Column
{
    use PresentsImage;

    public function cellData(Model $record): array
    {
        return $this->imageContent($this->resolveValue($record), $record);
    }
}
