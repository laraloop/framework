<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

use Illuminate\Database\Eloquent\Model;

/** @internal Optional context capability; ordinary cellData/content extension signatures stay unchanged. */
interface StoredFilePresentation extends ReadsStoredFile
{
    public function requiresFileContext(): bool;

    /** @return array<string,mixed>|null */
    public function contentFor(Model $record, ?FileReadContext $context): ?array;
}
