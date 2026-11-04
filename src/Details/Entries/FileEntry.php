<?php

declare(strict_types=1);

namespace Laraloop\Details\Entries;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\Contracts\PreparesReadValues;
use Laraloop\Support\Concerns\PreparesFileReadValues;
use Laraloop\Support\Concerns\PresentsFile;
use Laraloop\Uploads\StoredFilePresentation;

class FileEntry extends Entry implements PreparesReadValues, StoredFilePresentation
{
    use PreparesFileReadValues;
    use PresentsFile;

    public function content(Model $record): array
    {
        throw new InvalidArgumentException('FileEntry requires a Resource context.');
    }
}
