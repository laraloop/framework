<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

use Illuminate\Database\Eloquent\Model;

/** @internal A declaration that can resolve a protected file from a record. */
interface ReadsStoredFile
{
    public function reference(Model $record): ?FileReference;

    public function supportsFilePurpose(string $purpose): bool;
}
