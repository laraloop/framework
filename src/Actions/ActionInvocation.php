<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Query\TableQuery;
use Laraloop\Tables\Selection\ResourceSelection;

/** @internal A resolved declaration; the bulk subject is populated only at execution. */
final class ActionInvocation
{
    public int $excluded = 0;

    /** @param Model|Collection<int, Model>|null $subject
     * @param array<string, mixed> $input */
    public function __construct(
        public readonly Request $request,
        public readonly Panel $panel,
        public readonly ResourceConfiguration $resource,
        public readonly ?RelationContext $relation,
        public readonly Action $action,
        public Model|Collection|null $subject,
        public readonly string $origin,
        public readonly string $successOrigin,
        public readonly ?TableQuery $criteria,
        public readonly ?ResourceSelection $selection,
        public readonly array $input,
    ) {}
}
