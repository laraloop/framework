<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Laraloop\Actions\AssociateAction;
use Laraloop\Actions\RecordPickerAction;
use Laraloop\Actions\RelationCandidates;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\BelongsToMany;
use Laraloop\Relations\HasMany;
use Laraloop\Relations\HasOne;
use Laraloop\Relations\RelationContext;
use Laraloop\Relations\RelationQuery;
use Laraloop\Tables\Filters\TrashedFilter;
use Laraloop\Uploads\ReadsStoredFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ResourceFileController
{
    public function __invoke(Request $request): StreamedResponse
    {
        $candidateKey = $request->route('action');
        $surface = $candidateKey !== null ? 'table' : (string) $request->route('surface');
        $purpose = (string) $request->route('purpose');
        abort_unless(in_array($surface, ['table', 'detail', 'form'], true) && in_array($purpose, ['download', 'preview'], true), 404);
        $resources = app(ResourceContext::class);
        $access = app(ResourceAccess::class);
        $relation = $request->route('relation') !== null ? RelationContext::resolve($request) : null;
        [$panel,$config] = $relation !== null ? [$relation->panel, $relation->resource] : $resources->resolve($request);
        $key = (string) $request->route($relation === null ? 'record' : 'relatedRecord');
        $component = (string) $request->route('component');
        abort_if($relation?->isManyToMany() && $surface !== 'table', 404);
        if ($surface === 'table') {
            $collection = $relation?->definition;
            abort_unless($collection === null || $collection instanceof HasMany || $collection instanceof BelongsToMany, 404);
            $table = $collection?->tableDefinition($config) ?? $config->resource->table();
            if ($candidateKey !== null) {
                abort_unless($relation !== null, 404);
                abort_unless(is_string($candidateKey), 404);
                $actions = $table->getStandaloneActions();
                $action = $actions[$candidateKey] ?? null;
                abort_unless($action instanceof RecordPickerAction, 404);
                $action->assertContext($relation);
                if ($action instanceof AssociateAction) {
                    $access->additionDecision($relation->parent, $config->resource->model())->authorize();
                }
                $table = $action->tableDefinition($config);
                $query = (new RelationCandidates($relation, $action))->query();
            } else {
                $query = $relation !== null ? app(RelationQuery::class)->configured($relation->relationship, $relation->definition, $config, $request) : $config->newQuery($request, true);
            }
            $trashed = false;
            foreach ($table->getFilters() as $filter) {
                $filter->validateModel(new ($config->resource->model()));
                $trashed = $trashed || $filter instanceof TrashedFilter;
            }
            $record = $resources->recordFromQuery($query, $key, $trashed);
            $access->authorize('view', $record);
            $declaration = null;
            foreach ($table->getColumns() as $column) {
                if ($column->key === $component) {
                    $declaration = $column;
                    break;
                }
            }
        } else {
            $record = $relation?->record($key, $surface === 'detail') ?? $resources->record($request, $config, $key, $surface === 'detail');
            $access->authorize($surface === 'form' ? 'update' : 'view', $record);
            if ($surface === 'detail') {
                $detail = $relation?->definition instanceof HasOne ? $relation->definition->detailDefinition($config) : $config->resource->detail();
                $declaration = $detail->entries($record)[$component] ?? null;
            } else {
                $context = new FormContext('edit', $record, $request, $panel, $config, $relation);
                $declaration = null;
                foreach ($config->resource->editForm($context)->fields($context) as $field) {
                    if ($field->name === $component) {
                        $declaration = $field;
                        break;
                    }
                }
            }
        }
        abort_unless($declaration instanceof ReadsStoredFile && $declaration->supportsFilePurpose($purpose), 404);
        $file = $declaration->reference($record);
        abort_if($file === null, 404);
        $disk = Storage::disk($file->disk);
        abort_unless($disk->exists($file->path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if ($purpose === 'preview') {
            $stream = $disk->readStream($file->path);
            abort_unless(is_resource($stream), 404);
            $prefix = fread($stream, 8192);
            $mime = is_string($prefix) ? (new \finfo(FILEINFO_MIME_TYPE))->buffer($prefix) : false;
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                fclose($stream);
                abort(404);
            }

            return response()->stream(function () use ($stream, $prefix): void {
                try {
                    echo $prefix;
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, 200, [...$headers, 'Content-Type' => $mime, 'Content-Disposition' => 'inline']);
        }

        return $disk->download($file->path, $file->originalName, $headers);
    }
}
