<?php

declare(strict_types=1);

namespace Laraloop\Reading;

use Illuminate\Http\Request;
use Laraloop\Panels\Panel;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Uploads\FileReadContext;

final readonly class ResourceReadContext
{
    public function __construct(public Panel $panel, public ResourceConfiguration $resource, public Request $request, public string $surface, public ?RelationContext $relation = null, public ?string $candidateAction = null) {}

    public function files(): FileReadContext
    {
        return new FileReadContext($this->panel, $this->resource, $this->surface, $this->relation, $this->candidateAction);
    }
}
