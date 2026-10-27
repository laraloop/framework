<?php

declare(strict_types=1);

namespace Laraloop\Resources;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ResourceConfiguration
{
    private string $routeSlug;

    /** @var (Closure(Builder<Model>, Request): mixed)|null */
    private ?Closure $queryCallback = null;

    /** @var (Closure(Builder<Model>, Request): mixed)|null */
    private ?Closure $indexCallback = null;

    final public function __construct(public readonly Resource $resource, public readonly string $name = 'default')
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
            throw new InvalidArgumentException('Invalid resource registration name.');
        }
        $this->routeSlug($resource->slug());
        $this->setUp();
    }

    protected function setUp(): void {}

    public function key(): string
    {
        return $this->resource->key().':'.$this->name;
    }

    public function slug(): string
    {
        return $this->routeSlug;
    }

    public function routeSlug(string $slug): static
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
            throw new InvalidArgumentException('Resource slug must be one URL segment.');
        }
        $this->routeSlug = $slug;

        return $this;
    }

    /**
     * Customize the supplied Eloquent builder; the callback return value is ignored.
     * Group orWhere clauses with where(function (...) { ... }) to preserve other query conditions.
     *
     * @param  Closure(Builder<Model>, Request): mixed  $callback
     */
    public function query(Closure $callback): static
    {
        $this->queryCallback = $callback;

        return $this;
    }

    /**
     * Customize the Index builder after the common query; the callback return value is ignored.
     * Group orWhere clauses with where(function (...) { ... }) to preserve other query conditions.
     *
     * @param  Closure(Builder<Model>, Request): mixed  $callback
     */
    public function indexQuery(Closure $callback): static
    {
        $this->indexCallback = $callback;

        return $this;
    }

    /** @return Builder<Model> */
    public function newQuery(Request $request, bool $index = false): Builder
    {
        $query = ($this->resource->model())::query();
        $this->applyQuery($query, $request);
        if ($index && $this->indexCallback) {
            ($this->indexCallback)($query, $request);
        }

        return $query;
    }

    /**
     * Apply only the common configuration to an existing Eloquent builder.
     *
     * @param  Builder<Model>  $query
     */
    public function applyQuery(Builder $query, Request $request): void
    {
        if ($this->queryCallback !== null) {
            ($this->queryCallback)($query, $request);
        }
    }

    public function routeName(string $panel, string $operation): string
    {
        return 'laraloop.'.sha1($panel.'|'.$this->key()).'.'.$operation;
    }
}
