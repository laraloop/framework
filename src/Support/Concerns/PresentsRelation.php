<?php

declare(strict_types=1);

namespace Laraloop\Support\Concerns;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Reading\ResourceReadContext;
use Laraloop\Relations\RelationReadValues;
use Laraloop\Resources\Resource;

trait PresentsRelation
{
    /** @var class-string<resource>|null */
    private ?string $resourceClass = null;

    private ?string $registration = null;

    /** @param class-string<resource> $class */
    public function resource(string $class, ?string $registration = null): static
    {
        if (! is_subclass_of($class, Resource::class)) {
            throw new InvalidArgumentException('Relation presentation requires a Resource class.');
        }
        $this->resourceClass = $class;
        $this->registration = $registration;

        return $this;
    }

    private function reader(?ResourceReadContext $context): RelationReadValues
    {
        if ($context === null || $this->resourceClass === null) {
            throw new InvalidArgumentException('Relation presentation requires a registered Resource context.');
        }

        return new RelationReadValues($this->key, $this->resourceClass, $this->registration, $this->multipleRelations(), $context);
    }

    public function validateReadContext(?ResourceReadContext $context): void
    {
        $this->reader($context);
    }

    /** @param list<Model> $records
     * @return list<array<string,mixed>|null> */
    public function prepareReadValues(array $records, ?ResourceReadContext $context): array
    {
        return $this->reader($context)->prepare($records);
    }
}
