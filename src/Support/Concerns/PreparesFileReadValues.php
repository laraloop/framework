<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\ResourceReadContext;

trait PreparesFileReadValues
{
    public function validateReadContext(?ResourceReadContext $context): void
    {
        if ($this->requiresFileContext() && $context === null) {
            throw new InvalidArgumentException('Stored file presentation requires a Resource context.');
        }
    }

    /** @param list<Model> $records
     * @return list<array<string,mixed>|null> */
    public function prepareReadValues(array $records, ?ResourceReadContext $context): array
    {
        $this->validateReadContext($context);

        return array_map(fn (Model $record) => $this->contentFor($record, $context?->files()), $records);
    }
}
