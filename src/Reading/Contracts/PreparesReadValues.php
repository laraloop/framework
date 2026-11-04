<?php

declare(strict_types=1);

namespace Laraloop\Reading\Contracts;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Reading\ResourceReadContext;

/** Optional batch preparation; ordinary cellData/content extension signatures remain unchanged. */
interface PreparesReadValues
{
    public function validateReadContext(?ResourceReadContext $context): void;

    /** @param list<Model> $records
     * @return list<array<string, mixed>|null> Contents in the same order as the records. */
    public function prepareReadValues(array $records, ?ResourceReadContext $context): array;
}
