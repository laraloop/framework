<?php

declare(strict_types=1);

namespace Laraloop\Dashboards;

use InvalidArgumentException;
use Laraloop\Layouts\Grid;
use Laraloop\Widgets\Widget;
use Laraloop\Widgets\WidgetContext;

final class Dashboard
{
    private ?string $label = null;

    /** @var array<Widget|Grid> */
    private array $schema = [];

    public static function make(): self
    {
        return new self;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? __('laraloop::messages.dashboard');
    }

    /** @param array<Widget|Grid> $schema */
    public function schema(array $schema): self
    {
        $this->schema = $schema;
        $this->widgets();

        return $this;
    }

    /** @return array<string, Widget> */
    public function widgets(): array
    {
        $widgets = [];
        $visit = function (array $nodes) use (&$visit, &$widgets): void {
            foreach ($nodes as $node) {
                if ($node instanceof Grid) {
                    $visit($node->getSchema());
                } elseif ($node instanceof Widget) {
                    if (isset($widgets[$node->name])) {
                        throw new InvalidArgumentException('Duplicate Dashboard Widget: '.$node->name);
                    }
                    $widgets[$node->name] = $node;
                } else {
                    throw new InvalidArgumentException('Dashboard schema accepts only Widget and Grid.');
                }
            }
        };
        $visit($this->schema);

        return $widgets;
    }

    /** @return array<string, mixed> */
    public function toData(WidgetContext $context): array
    {
        $this->widgets();
        $visit = function (array $nodes) use (&$visit, $context): array {
            $data = [];
            foreach ($nodes as $node) {
                if ($node instanceof Grid) {
                    $children = $visit($node->getSchema());
                    if ($children !== []) {
                        $data[] = ['kind' => 'grid', 'columns' => $node->getColumns(), 'align' => $node->getAlign() ?? 'stretch', 'schema' => $children];
                    }
                } elseif ($node instanceof Widget && $node->allows()) {
                    $url = route('laraloop.'.$context->panel->key().'.dashboard.widgets.show', ['widget' => $node->name], absolute: false);
                    $data[] = ['kind' => 'widget', 'widget' => $node->toData($context, $url)];
                }
            }

            return $data;
        };

        return ['label' => $this->getLabel(), 'schema' => $visit($this->schema)];
    }
}
