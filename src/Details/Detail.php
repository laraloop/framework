<?php

declare(strict_types=1);

namespace Laraloop\Details;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Details\Data\DetailData;
use Laraloop\Details\Entries\Entry;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Reading\ResourceReadContext;

final class Detail
{
    /** @var list<Action> */
    private array $actions = [];

    /** @param list<Action> $actions */
    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    /** @return array<string, Action> */
    public function getActions(?Model $model = null): array
    {
        return Action::definitions($this->actions, 'Detail.actions', $model);
    }

    /** @var array<mixed> */
    private array $schema = [];

    public static function make(): self
    {
        return new self;
    }

    /** @param array<mixed> $nodes */
    public function schema(array $nodes): self
    {
        $this->schema = $nodes;

        return $this;
    }

    public function toData(Model $record, ?ResourceReadContext $context = null): DetailData
    {
        $entries = [];

        return new DetailData($this->prepare($this->schema, $record, 'Detail.schema', $entries, $context));
    }

    /** @internal
     * @return array<string, Entry> */
    public function entries(Model $record): array
    {
        $entries = [];
        $this->prepare($this->schema, $record, 'Detail.schema', $entries, serialize: false);

        return $entries;
    }

    /** @param array<mixed> $nodes
     * @param array<string, Entry> $entries
     * @return list<array<string, mixed>> */
    private function prepare(array $nodes, Model $record, string $path, array &$entries, ?ResourceReadContext $context = null, bool $serialize = true): array
    {
        if (! array_is_list($nodes)) {
            throw new InvalidArgumentException("{$path} must be an ordered list.");
        }
        $sections = [];
        $data = [];
        foreach ($nodes as $index => $node) {
            $location = "{$path}[{$index}]";
            if ($node instanceof Entry) {
                if (isset($entries[$node->key])) {
                    throw new InvalidArgumentException("{$location}: duplicate Entry key [{$node->key}].");
                }
                $entries[$node->key] = $node;
                if ($serialize) {
                    $data[] = ['kind' => 'entry', ...$node->toData($record, $context)->toArray()];
                }
            } elseif ($node instanceof Section) {
                if (trim($node->key) === '' || isset($sections[$node->key])) {
                    throw new InvalidArgumentException("{$location}: Section key must be nonempty and unique among siblings [{$node->key}].");
                }
                $sections[$node->key] = true;
                $data[] = ['kind' => 'section', 'key' => $node->key, 'label' => $node->getLabel(), 'description' => $node->getDescription(), 'schema' => $this->prepare($node->getSchema(), $record, "{$location}.schema", $entries, $context, $serialize)];
            } elseif ($node instanceof Card) {
                $children = $this->prepare($node->getSchema(), $record, "{$location}.schema", $entries, $context, $serialize);
                if ($children !== []) {
                    $data[] = ['kind' => 'card', 'label' => $node->getLabel(), 'description' => $node->getDescription(), 'schema' => $children];
                }
            } elseif ($node instanceof Grid) {
                $data[] = ['kind' => 'grid', 'columns' => $node->getColumns(), ...($node->getAlign() !== null ? ['align' => $node->getAlign()] : []), 'schema' => $this->prepare($node->getSchema(), $record, "{$location}.schema", $entries, $context, $serialize)];
            } else {
                throw new InvalidArgumentException("{$location}: expected Entry, Section, Card or Grid.");
            }
        }

        return $data;
    }
}
