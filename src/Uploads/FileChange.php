<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

/** @internal A resolved change produced only after validation and storage. */
final readonly class FileChange
{
    public function __construct(public ?FileReference $reference, public bool $keep = false) {}
}
