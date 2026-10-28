<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Form;

class Action
{
    /** @param list<Action> $definitions
     * @return array<string, Action> */
    public static function definitions(array $definitions): array
    {
        $actions = [];
        $primary = null;
        foreach ($definitions as $action) {
            $action->validate();
            if ($action->isPrimary()) {
                if ($primary !== null) {
                    throw new InvalidArgumentException('Multiple primary Index actions: '.$primary.' and '.$action->name);
                }
                $primary = $action->name;
            }
            if (isset($actions[$action->name])) {
                throw new InvalidArgumentException('Duplicate action name: '.$action->name);
            }
            $actions[$action->name] = $action;
        }

        return $actions;
    }

    protected string $target = 'record';

    protected ?string $navigation = null;

    protected ?string $ability = null;

    /** @var 'delete'|'restore'|'forceDelete'|null */
    protected ?string $modelOperation = null;

    protected ?string $label = null;

    protected ?string $icon = null;

    protected bool $iconOnly = false;

    protected bool $destructive = false;

    protected bool $primary = false;

    protected bool $confirmation = false;

    protected bool $skipUnauthorized = false;

    protected bool $disabledUnauthorized = false;

    /** @var list<string>|null */
    protected ?array $pages = null;

    private bool $conflictingTargets = false;

    private ?Closure $callback = null;

    private string|Closure|null $url = null;

    private Form|Closure|null $form = null;

    /** @var array<string, mixed>|Closure|null */
    private array|Closure|null $values = null;

    private ?string $dialogTitle = null;

    private ?string $dialogDescription = null;

    private ?string $confirmLabel = null;

    private ?string $cancelLabel = null;

    private ?string $successMessage = null;

    final public function __construct(public readonly string $name)
    {
        if (! preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
            throw new InvalidArgumentException('Invalid action name.');
        }
        $this->setUp();
    }

    protected function setUp(): void {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function iconButton(): static
    {
        $this->iconOnly = true;

        return $this;
    }

    public function primary(bool $condition = true): static
    {
        $this->primary = $condition;

        return $this;
    }

    public function isPrimary(): bool
    {
        return $this->primary;
    }

    public function authorize(string $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    public function action(Closure $callback): static
    {
        $this->callback = $callback;

        return $this;
    }

    public function url(string|Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function form(Form|Closure $form): static
    {
        $this->form = $form;

        return $this;
    }

    /** @param array<string, mixed>|Closure $values */
    public function fillForm(array|Closure $values): static
    {
        $this->values = $values;

        return $this;
    }

    public function skipUnauthorizedRecords(): static
    {
        $this->skipUnauthorized = true;

        return $this;
    }

    public function disabledWhenUnauthorized(): static
    {
        $this->disabledUnauthorized = true;

        return $this;
    }

    public function onPages(string ...$pages): static
    {
        $this->pages = array_values($pages);

        return $this;
    }

    public function requiresConfirmation(): static
    {
        $this->confirmation = true;

        return $this;
    }

    public function destructive(): static
    {
        $this->destructive = true;
        $this->confirmation = true;

        return $this;
    }

    public function dialogTitle(string $title): static
    {
        $this->dialogTitle = $title;

        return $this;
    }

    public function dialogDescription(string $description): static
    {
        $this->dialogDescription = $description;

        return $this;
    }

    public function confirmLabel(string $label): static
    {
        $this->confirmLabel = $label;

        return $this;
    }

    public function cancelLabel(string $label): static
    {
        $this->cancelLabel = $label;

        return $this;
    }

    public function successMessage(string $message): static
    {
        $this->successMessage = $message;

        return $this;
    }

    public function bulk(): static
    {
        return $this->changeTarget('bulk');
    }

    public function standalone(): static
    {
        return $this->changeTarget('standalone');
    }

    private function changeTarget(string $target): static
    {
        $this->conflictingTargets = $this->conflictingTargets || ($this->target !== 'record' && $this->target !== $target);
        $this->target = $target;

        return $this;
    }

    public function validate(): void
    {
        if ($this->conflictingTargets) {
            $this->invalid('bulk() and standalone() cannot be combined.');
        }
        if ($this->navigation !== null) {
            $target = $this->navigation === 'create' ? 'standalone' : 'record';
            if ($this->callback !== null || $this->url !== null || $this->target !== $target) {
                $this->invalid('Preset navigation cannot override its destination or target.');
            }
            $ability = match ($this->navigation) {
                'create' => 'create',
                'show' => 'view',
                default => 'update',
            };
            if ($this->ability !== $ability) {
                $this->invalid('Preset navigation cannot override its authorization ability.');
            }
        } elseif ($this->modelOperation !== null) {
            if ($this->callback !== null || $this->url !== null || $this->form !== null || $this->target === 'standalone') {
                $this->invalid('Model operations cannot override their command, declare a Form or use standalone.');
            }
            if ($this->ability !== $this->modelOperation || ! $this->confirmation) {
                $this->invalid('Model operations require their own ability and confirmation.');
            }
        } elseif (($this->callback === null) === ($this->url === null)) {
            $this->invalid('Declare exactly one of action() or url().');
        }
        if ($this->isLink()) {
            if ($this->target === 'bulk') {
                $this->invalid('Navigation cannot use bulk.');
            }
            if ($this->form !== null) {
                $this->invalid('Navigation cannot declare a parameter Form.');
            }
            if ($this->confirmation) {
                $this->invalid('Navigation cannot require confirmation.');
            }
        }
        if ($this->values !== null && $this->form === null) {
            $this->invalid('fillForm() requires a parameter Form.');
        }
        if ($this->target === 'standalone' && $this->ability === null) {
            $this->invalid('Standalone commands require an explicit authorization ability.');
        }
        if ($this->ability !== null && trim($this->ability) === '') {
            $this->invalid('The authorization ability cannot be empty.');
        }
        if ($this->pages !== null && ($this->target !== 'record' || array_diff($this->pages, ['index', 'detail', 'edit']) !== [])) {
            $this->invalid('onPages() accepts index, detail and edit for record actions only.');
        }
        if ($this->primary && $this->target !== 'standalone') {
            $this->invalid('primary() requires a standalone Index action.');
        }
        if ($this->skipUnauthorized && $this->target !== 'bulk') {
            $this->invalid('skipUnauthorizedRecords() requires a bulk action.');
        }
        if ($this->disabledUnauthorized && $this->target !== 'record') {
            $this->invalid('disabledWhenUnauthorized() requires a record action.');
        }
        if ($this->iconOnly && ($this->icon === null || trim($this->icon) === '')) {
            $this->invalid('iconButton() requires a non-empty icon.');
        }
    }

    private function invalid(string $reason): never
    {
        throw new InvalidArgumentException('Invalid action configuration: '.$this->name.'. '.$reason);
    }

    /** @internal Validate a preset against the registered model before resolving records. */
    public function validateModel(Model $model): void
    {
        if (in_array($this->modelOperation, ['restore', 'forceDelete'], true) && ! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            $this->invalid('This operation requires a SoftDeletes model.');
        }
    }

    /** @internal Only model operation presets opt into resolving trashed records. */
    public function includesTrashed(): bool
    {
        return $this->modelOperation !== null;
    }

    /** @internal Shared by presentation and submission; independent from authorization. */
    public function appliesTo(Model $record): bool
    {
        $trashed = in_array(SoftDeletes::class, class_uses_recursive($record), true) && method_exists($record, 'trashed') && $record->trashed();

        return match ($this->modelOperation) {
            'delete' => ! $trashed,
            'restore', 'forceDelete' => $trashed,
            default => ! $trashed || $this->navigation === 'show',
        };
    }

    /** @internal A removed record cannot be the successful return destination. */
    public function removesRecord(): bool
    {
        return in_array($this->modelOperation, ['delete', 'forceDelete'], true);
    }

    public function target(): string
    {
        return $this->target;
    }

    public function isLink(): bool
    {
        return $this->navigation !== null || $this->url !== null;
    }

    public function navigation(): ?string
    {
        return $this->navigation;
    }

    public function hasForm(): bool
    {
        return $this->form !== null;
    }

    public function skipsUnauthorized(): bool
    {
        return $this->skipUnauthorized;
    }

    public function showsUnauthorized(): bool
    {
        return $this->disabledUnauthorized;
    }

    public function usesDefaultAuthorization(): bool
    {
        return $this->ability === null;
    }

    public function ability(): string
    {
        return $this->ability ?? ($this->destructive ? 'runDestructiveAction' : 'runAction');
    }

    public function successText(): string
    {
        return $this->successMessage ?? __('Operation completed');
    }

    public function labelText(): string
    {
        return $this->label ?? $this->name;
    }

    /** @return list<string> */
    public function pages(): array
    {
        return $this->pages ?? ($this->target !== 'record' || $this->navigation === 'show' ? ['index'] : ['index', 'detail']);
    }

    /** @return array<string, mixed> */
    public function presentation(): array
    {
        return ['key' => $this->name, 'label' => $this->labelText(), 'icon' => $this->icon, 'iconOnly' => $this->iconOnly, 'primary' => $this->primary, 'destructive' => $this->destructive, 'target' => $this->target];
    }

    /** @return array{title:string, description:string, confirmLabel:string, cancelLabel:string}|null */
    public function dialog(): ?array
    {
        return $this->hasForm() || $this->confirmation ? [
            'title' => $this->dialogTitle ?? $this->labelText(),
            'description' => $this->dialogDescription ?? ($this->confirmation ? __('Confirm this operation.') : ''),
            'confirmLabel' => $this->confirmLabel ?? $this->labelText(),
            'cancelLabel' => $this->cancelLabel ?? __('Cancel'),
        ] : null;
    }

    /** @param Model|Collection<int, Model>|null $subject */
    public function destination(Model|Collection|null $subject): string
    {
        return $this->url instanceof Closure ? ($subject === null ? ($this->url)() : ($this->url)($subject)) : (string) $this->url;
    }

    /** @param Model|Collection<int, Model>|null $subject */
    public function parameterForm(Model|Collection|null $subject): ?Form
    {
        return $this->form instanceof Closure ? ($subject === null ? ($this->form)() : ($this->form)($subject)) : $this->form;
    }

    /** @param Model|Collection<int, Model>|null $subject
     * @return array<string, mixed> */
    public function initialValues(Model|Collection|null $subject): array
    {
        return $this->values instanceof Closure ? ($subject === null ? ($this->values)() : ($this->values)($subject)) : ($this->values ?? []);
    }

    /** @param Model|Collection<int, Model>|null $subject
     * @param array<string, mixed> $data */
    public function run(Model|Collection|null $subject, array $data): mixed
    {
        if ($this->modelOperation !== null) {
            foreach ($subject instanceof Collection ? $subject : [$subject] as $record) {
                if (! $record instanceof Model || ! method_exists($record, $this->modelOperation)) {
                    throw new InvalidArgumentException('Model operations require records.');
                }
                if ($record->{$this->modelOperation}() === false) {
                    throw ValidationException::withMessages(['_action' => __('Operation was not completed.')]);
                }
            }

            return null;
        }
        if ($this->callback === null) {
            throw new InvalidArgumentException('Cannot execute a navigation action.');
        }

        return $subject === null ? ($this->callback)($data) : ($this->callback)($subject, $data);
    }
}
