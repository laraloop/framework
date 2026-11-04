<?php

declare(strict_types=1);

namespace Laraloop\Resources;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\Related;
use Laraloop\Search\GlobalSearch;
use Laraloop\Tables\Table;

abstract class Resource
{
    final public function __construct() {}

    protected static string $key;

    protected static string $slug;

    /** @var class-string<Model> */
    protected static string $model;

    /** @var class-string<ResourceConfiguration> */
    protected static string $configuration = ResourceConfiguration::class;

    public static function make(string $name = 'default'): ResourceConfiguration
    {
        return new static::$configuration(new static, $name);
    }

    public function key(): string
    {
        return static::$key;
    }

    public function slug(): string
    {
        return static::$slug;
    }

    /** @return class-string<Model> */
    public function model(): string
    {
        return static::$model;
    }

    /** @return list<Related> */
    public function relations(): array
    {
        return [];
    }

    /** @return array<string, Related> */
    final public function relationDefinitions(): array
    {
        $relations = [];
        foreach ($this->relations() as $relation) {
            $relation->resourceClass();
            if (isset($relations[$relation->name])) {
                throw new \InvalidArgumentException('Duplicate relation name: '.$relation->name);
            }
            $relations[$relation->name] = $relation;
        }

        return $relations;
    }

    public function globalSearch(): ?GlobalSearch
    {
        return null;
    }

    public function icon(): ?string
    {
        return null;
    }

    protected static ?string $titleAttribute = null;

    public function singularLabel(): string
    {
        return $this->label();
    }

    public function recordTitle(Model $record): string
    {
        $title = static::$titleAttribute !== null ? $record->getAttribute(static::$titleAttribute) : null;

        return $title === null || $title === '' ? $this->singularLabel().' #'.$record->getKey() : (string) $title;
    }

    abstract public function label(): string;

    abstract public function table(): Table;

    abstract public function form(FormContext $context): Form;

    abstract public function detail(): Detail;

    /**
     * Prepare the filled record before CRUD persistence (create/edit, ordinary or Related).
     * The context has record, request, panel and resource; relation is present only for Related.
     * Mutate the record without saving it. Changes are not automatically revalidated.
     */
    public function beforeSave(FormContext $context): void {}

    /**
     * Runs once after successful CRUD persistence, with the same context and saved record.
     * This is not afterCommit; errors propagate without automatic rollback or retry.
     * Changes made here are not automatically saved.
     */
    public function afterSave(FormContext $context): void {}

    public function createForm(FormContext $context): Form
    {
        return $this->form($context);
    }

    public function editForm(FormContext $context): Form
    {
        return $this->form($context);
    }
}
