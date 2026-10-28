<?php

declare(strict_types=1);

namespace Laraloop\Resources;

use Illuminate\Database\Eloquent\Model;
use Laraloop\Actions\Action;
use Laraloop\Details\Detail;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Relations\HasMany;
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

    /** @return list<Action> */
    public function actions(): array
    {
        return [];
    }

    /** @return array<string, Action> */
    final public function actionDefinitions(): array
    {
        $actions = Action::definitions($this->actions());
        $model = new (static::$model);
        foreach ($actions as $action) {
            $action->validateModel($model);
        }

        return $actions;
    }

    /** @return list<HasMany> */
    public function relations(): array
    {
        return [];
    }

    /** @return array<string, HasMany> */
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

    public function icon(): ?string
    {
        return null;
    }

    abstract public function label(): string;

    abstract public function table(): Table;

    abstract public function form(FormContext $context): Form;

    abstract public function detail(): Detail;

    public function createForm(FormContext $context): Form
    {
        return $this->form($context);
    }

    public function editForm(FormContext $context): Form
    {
        return $this->form($context);
    }
}
