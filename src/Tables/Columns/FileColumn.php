<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Support\Concerns\PresentsFile;
use Laraloop\Uploads\StoredFilePresentation;

class FileColumn extends Column implements StoredFilePresentation
{
    use PresentsFile;

    public function cellData(Model $record): array
    {
        throw new InvalidArgumentException('FileColumn requires a Resource context.');
    }
}
