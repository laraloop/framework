<?php

declare(strict_types=1);

namespace Laraloop\Relations;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Actions\CreateAction;
use Laraloop\Actions\EditAction;
use Laraloop\Actions\ViewAction;
use Laraloop\Resources\Resource;
use Laraloop\Resources\ResourceConfiguration;
use Laraloop\Tables\Table;

final class HasMany
{
    /** @var array<string, Action>|null */
    private ?array $actionOverride = null;

    /** @param list<Action> $actions */
    public function actions(array $actions): self
    {
        foreach ($actions as $action) {
            if (! $action instanceof CreateAction && ! $action instanceof ViewAction && ! $action instanceof EditAction && $action->target() !== 'bulk') {
                throw new InvalidArgumentException('HasMany actions support Create, View, Edit and bulk actions.');
            }
        }
        $this->actionOverride = Action::definitions($actions);

        return $this;
    }

    /** @return array<string, Action> */
    public function actionDefinitions(ResourceConfiguration $config): array
    {
        $actions = $this->actionOverride ?? array_filter($config->resource->actionDefinitions(),
            fn (Action $action) => $action instanceof CreateAction || $action instanceof ViewAction || $action instanceof EditAction || $action->target() === 'bulk');
        foreach ($actions as $action) {
            $action->validateModel(new ($config->resource->model()));
        }

        return $actions;
    }

    private ?string $label = null;

    /** @var class-string<\Laraloop\Resources\Resource>|null */
    private ?string $resourceClass = null;

    private ?string $registration = null;

    /** @var Table|(Closure(Table): Table)|null */
    private Table|Closure|null $tableOverride = null;

    /** @var (Closure(Builder<Model>, Request): mixed)|null */
    private ?Closure $queryCallback = null;

    private function __construct(public readonly string $name)
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name) || $name === 'edit') {
            throw new InvalidArgumentException('Invalid or reserved relation name: '.$name);
        }
    }

    public static function make(string $relationship): self
    {
        return new self($relationship);
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? $this->name;
    }

    /** @param class-string<\Laraloop\Resources\Resource> $class */
    public function resource(string $class, ?string $registration = null): self
    {
        if (! is_subclass_of($class, Resource::class)) {
            throw new InvalidArgumentException('Relation '.$this->name.' requires a Resource class.');
        }
        $this->resourceClass = $class;
        $this->registration = $registration;

        return $this;
    }

    /** @return class-string<\Laraloop\Resources\Resource> */
    public function resourceClass(): string
    {
        return $this->resourceClass ?? throw new InvalidArgumentException('Missing Resource for relation: '.$this->name);
    }

    public function registration(): ?string
    {
        return $this->registration;
    }

    /** @param Table|Closure(Table): Table $table */
    public function table(Table|Closure $table): self
    {
        $this->tableOverride = $table;

        return $this;
    }

    public function tableDefinition(ResourceConfiguration $config): Table
    {
        if ($this->tableOverride instanceof Table) {
            return clone $this->tableOverride;
        }
        $table = clone $config->resource->table();

        return $this->tableOverride === null ? $table : ($this->tableOverride)($table);
    }

    /**
     * Customize the native relation builder after the Resource common query; return value ignored.
     * Group orWhere clauses with where(function (...) { ... }) to preserve other query conditions.
     *
     * @param  Closure(Builder<Model>, Request): mixed  $callback
     */
    public function query(Closure $callback): self
    {
        $this->queryCallback = $callback;

        return $this;
    }

    /** @param Builder<Model> $query */
    public function applyQuery(Builder $query, Request $request): void
    {
        if ($this->queryCallback !== null) {
            ($this->queryCallback)($query, $request);
        }
    }
}
