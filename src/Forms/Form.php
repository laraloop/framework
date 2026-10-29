<?php

declare(strict_types=1);

namespace Laraloop\Forms;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Laraloop\Actions\Action;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\Field;
use Laraloop\Layouts\Card;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Grid;
use Laraloop\Layouts\Section;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

final class Form
{
    private ?int $maxWidth = 720;

    public function maxWidth(?int $pixels): self
    {
        if ($pixels !== null && $pixels <= 0) {
            throw new InvalidArgumentException('Form.maxWidth must be positive or null.');
        }
        $this->maxWidth = $pixels;

        return $this;
    }

    /** @var list<Action> */
    private array $actions = [];

    /** @param list<Action> $actions */
    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    /** @return array<string, Action> */
    public function getActions(FormContext $context): array
    {
        $this->validateActionContext($context);

        return Action::definitions($this->actions, 'Form.actions', $context->record);
    }

    private function validateActionContext(FormContext $context): void
    {
        if ($this->actions !== [] && $context->operation !== 'edit') {
            throw new InvalidArgumentException('Form.actions ['.$this->actions[0]->name.'] requires the Edit context; received '.$context->operation.'.');
        }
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

    /** @return array{schema: list<array<string, mixed>>, fields: list<Field>} */
    private function prepare(FormContext $context, bool $serialize = false): array
    {
        $this->validateActionContext($context);
        $fields = [];
        $names = [];
        $schema = $this->walk($this->schema, $context, 'Form.schema', 'form', $names, $fields, $serialize);

        return ['schema' => $schema, 'fields' => $fields];
    }

    /** @param array<mixed> $nodes
     * @param array<string, true> $names
     * @param list<Field> $fields
     * @return list<array<string, mixed>> */
    private function walk(array $nodes, FormContext $context, string $path, string $parent, array &$names, array &$fields, bool $serialize): array
    {
        if (! array_is_list($nodes)) {
            throw new InvalidArgumentException("{$path} must be an ordered list.");
        }
        $keys = [];
        $tabsCount = 0;
        $data = [];
        foreach ($nodes as $index => $node) {
            $location = "{$path}[{$index}]";
            if (($parent === 'tabs' && ! $node instanceof Tab) ||
                ($parent === 'form-layout' && ! ($node instanceof Field || $node instanceof FormLayout)) ||
                ($parent !== 'tabs' && $node instanceof Tab) ||
                ($node instanceof Tabs && ($parent !== 'form' || ++$tabsCount > 1))) {
                throw new InvalidArgumentException("{$location}: invalid child of {$parent}; nested Tabs are not supported.");
            }
            if ($node instanceof Field) {
                if (isset($names[$node->name])) {
                    throw new InvalidArgumentException("{$location}: duplicate Field name [{$node->name}].");
                }
                $names[$node->name] = true;
                if (! $node->participates($context)) {
                    continue;
                }
                if ($context->operation === 'action' && $node->name === '_action') {
                    throw new InvalidArgumentException("{$location}: _action is reserved for action errors.");
                }
                $fields[] = $node;
                $data[] = $serialize ? ['kind' => 'field', ...$node->toData($context)->toArray()] : ['kind' => 'field'];

                continue;
            }
            if (! ($node instanceof Card || $node instanceof Section || $node instanceof Grid || $node instanceof Tabs || $node instanceof Tab || $node instanceof FormLayout)) {
                throw new InvalidArgumentException("{$location}: expected Field or supported Form container.");
            }
            if ($node instanceof Section || $node instanceof Tabs || $node instanceof Tab) {
                if (trim($node->key) === '' || isset($keys[$node->key])) {
                    throw new InvalidArgumentException("{$location}: container key must be nonempty and unique among siblings [{$node->key}].");
                }
                $keys[$node->key] = true;
            }
            $definition = match (true) {
                $node instanceof Card => ['kind' => 'card', 'label' => $node->getLabel(), 'description' => $node->getDescription()],
                $node instanceof Section => ['kind' => 'section', 'key' => $node->key, 'label' => $node->getLabel(), 'description' => $node->getDescription()],
                $node instanceof Grid => ['kind' => 'grid', 'columns' => $node->getColumns()],
                $node instanceof Tabs => ['kind' => 'tabs', 'key' => $node->key],
                $node instanceof Tab => ['kind' => 'tab', 'key' => $node->key, 'label' => $node->getLabel()],
                $node instanceof FormLayout => ['kind' => 'form-layout', 'direction' => $node->getDirection()],
            };
            $children = $this->walk($node->getSchema(), $context, "{$location}.schema", $definition['kind'], $names, $fields, $serialize);
            if ($children !== []) {
                if ($node instanceof Grid) {
                    $onlyFields = count(array_filter($children, fn (array $child) => $child['kind'] === 'field')) === count($children);
                    $definition['align'] = $node->getAlign() ?? ($onlyFields ? 'end' : 'stretch');
                }
                $data[] = [...$definition, 'schema' => $children];
            }
        }

        return $data;
    }

    /** @return list<Field> */
    public function fields(FormContext $context): array
    {
        return $this->prepare($context)['fields'];
    }

    /** @param array<string, mixed>|null $values */
    public function toData(FormContext $context, ?array $values = null): FormData
    {
        $definition = $this->prepare($context, true);
        $prepared = [];
        foreach ($definition['fields'] as $field) {
            $prepared[$field->name] = $values !== null || $context->record === null
                ? $field->prepareValue($values[$field->name] ?? null)
                : $field->resolve($context->record);
        }

        return new FormData($definition['schema'], $prepared, $this->maxWidth);
    }

    /** @param array<string, mixed> $input
     * @return array<string, mixed> */
    public function validate(FormContext $context, array $input): array
    {
        $rules = [];
        $labels = [];
        foreach ($this->prepare($context)['fields'] as $field) {
            $rules[$field->name] = $field->validationRules($context);
            $labels[$field->name] = $field->getLabel();
        }

        return Validator::make($input, $rules, [], $labels)->validate();
    }

    /** @param array<string, mixed> $validated */
    public function fill(FormContext $context, array $validated): void
    {
        if ($context->record === null) {
            throw new InvalidArgumentException('Cannot fill a form without a record.');
        }
        foreach ($this->prepare($context)['fields'] as $field) {
            if (array_key_exists($field->name, $validated)) {
                $field->fill($context->record, $validated[$field->name]);
            }
        }
    }
}
