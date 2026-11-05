<?php

declare(strict_types=1);

namespace Laraloop\Uploads;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Http\ResourceAccess;
use Laraloop\Panels\Panel;
use Laraloop\Relations\RelationContext;
use Laraloop\Resources\ResourceConfiguration;

/** @internal The registered surface that owns a protected file link. */
final readonly class FileReadContext
{
    public function __construct(public Panel $panel, public ResourceConfiguration $resource, public string $surface, public ?RelationContext $relation = null, public ?string $candidateAction = null) {}

    public function allowed(Model $record): bool
    {
        return app(ResourceAccess::class)->allows($this->surface === 'form' ? 'update' : 'view', $record);
    }

    public function url(Model $record, string $component, string $purpose, FileReference $reference): string
    {
        $extra = ['surface' => $this->surface, 'component' => $component, 'purpose' => $purpose,
            'revision' => hash_hmac('sha256', $reference->path, (string) config('app.key'))];

        if ($this->candidateAction !== null && $this->relation !== null) {
            unset($extra['surface']);

            return $this->relation->url('actions.files', $record, ['action' => $this->candidateAction, ...$extra]);
        }

        return $this->relation?->url('files', $record, $extra)
            ?? route($this->resource->routeName($this->panel->key(), 'files'), ['record' => $record->getRouteKey(), ...$extra], false);
    }
}
