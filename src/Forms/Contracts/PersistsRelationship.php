<?php

declare(strict_types=1);

namespace Laraloop\Forms\Contracts;

use Laraloop\Forms\FormContext;

/** Optional post-model persistence, within the Resource save transaction. */
interface PersistsRelationship
{
    public function persistRelationship(FormContext $context, mixed $value): void;
}
