<?php

declare(strict_types=1);

namespace Laraloop\Tables\Columns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PreparesFileReadValues;
use Laraloop\Support\Concerns\PresentsFile;
use Laraloop\Uploads\StoredFilePresentation;

class FileColumn extends Column implements PreparesReadValues, StoredFilePresentation
{
    use PreparesFileReadValues;
    use PresentsFile;

    public function cellData(Model $record): array
    {
        throw new InvalidArgumentException('FileColumn requires a Resource context.');
    }
}
