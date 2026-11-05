<?php

declare(strict_types=1);

namespace Laraloop\Actions;

use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Laraloop\Forms\Form;
use Laraloop\Relations\RelationContext;

class Action
{
    /** @internal Normalize declarations without changing the caller's instances.
     * @param list<Action> $definitions
     * @return array<string, Action> */
    public static function definitions(array $definitions, string $group, ?Model $model = null): array
    {
        $target = match ($group) {
            'Table.standaloneActions', 'HasOne.createAction' => 'standalone',
            'Table.bulkActions' => 'bulk',
            'Table.rowActions', 'Detail.actions', 'Form.actions' => 'record',
            default => throw new InvalidArgumentException('Unknown action group: '.$group),
        };
        $allowsPrimary = in_array($group, ['Table.standaloneActions', 'HasOne.createAction', 'Detail.actions', 'Form.actions'], true);
        $actions = [];
        $primary = null;
        foreach ($definitions as $definition) {
            $action = clone $definition;
            $action->target = $target;
            $action->group = $group;
            $action->validate($allowsPrimary);
            if ($model !== null) {
                $action->validateModel($model);
            }
            if ($action->isPrimary()) {
                if ($primary !== null) {
                    $action->invalid('Multiple primary actions: '.$primary.' and '.$action->name);
                }
                $primary = $action->name;
            }
            if (isset($actions[$action->name])) {
                $action->invalid('Duplicate action name: '.$action->name);
            }
            $actions[$action->name] = $action;
        }

        return $actions;
    }

    /** @internal Related supports navigation presets and record/bulk commands, but no generic links.
     * @param array<string, Action> $actions
     * @return array<string, Action> */
    public static function forRelated(array $actions, ?RelationContext $relation = null): array
    {
        if ($relation?->isManyToMany()) {
            return array_filter($actions, fn (Action $action) => $action instanceof AttachAction || $action instanceof DetachAction || $action instanceof ViewAction);
        }

        return array_filter($actions, fn (Action $action) => $action instanceof AssociateAction || $action->navigation !== null || (! $action->isLink() && in_array($action->target, ['record', 'bulk'], true)));
    }

    /** @internal Relational presets cannot be used outside their supported context. */
    public function assertContext(?RelationContext $relation): void
    {
        if ($relation?->isHasOne() && ! (
            ($this instanceof CreateAction && $this->group === 'HasOne.createAction')
            || ($this instanceof EditAction && in_array($this->group, ['Detail.actions', 'Form.actions'], true))
        )) {
            $this->invalid('HasOne supports only its Create action and Detail/Form Edit navigation.');
        }
        if (($this instanceof AttachAction || $this instanceof DetachAction) && ! $relation?->isManyToMany()) {
            $this->invalid('Attach/Detach require a BelongsToMany Related context.');
        }
        if (($this instanceof AssociateAction || $this instanceof DissociateAction) && ! ($relation?->relationship instanceof HasMany)) {
            $this->invalid('Associate/Dissociate require a HasMany Related context.');
        }
    }

    private bool $queued = false;

    private ?string $queueConnection = null;

    private ?string $queueName = null;

    /** Execute this command through a Laravel worker; bulk forms must be static. */
    public function queue(?string $connection = null, ?string $queue = null): static
    {
        $this->queued = true;
        $this->queueConnection = $connection;
        $this->queueName = $queue;

        return $this;
    }

    /** @internal */
    public function isQueued(): bool
    {
        return $this->queued;
    }

    /** @internal */
    public function queueConnection(): ?string
    {
        return $this->queueConnection;
    }

    /** @internal */
    public function queueName(): ?string
    {
        return $this->queueName;
    }

    /** @internal */
    public function group(): string
    {
        return $this->group;
    }

    private string $group = 'unresolved';

    protected string $target = 'record';

    protected ?string $navigation = null;

    protected string|Closure|null $ability = null;

    /** @var 'delete'|'restore'|'forceDelete'|null */
    protected ?string $modelOperation = null;

    protected string|Closure|null $label = null;

    protected string|Closure|null $icon = null;

    protected bool $iconOnly = false;

    protected bool $destructive = false;

    protected bool $primary = false;

    /** @var array{desktop:string, mobile:string}|null */
    private ?array $placement = null;

    protected bool $confirmation = false;

    private string $presentation = 'page';

    protected bool $skipUnauthorized = false;

    protected bool $disabledUnauthorized = false;

    private ?Closure $callback = null;

    private ?Closure $applicability = null;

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

    /** A record callback receives the configured Eloquent model and returns a string. */
    public function label(string|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** A record callback receives the configured Eloquent model and returns an icon name. */
    public function icon(string|Closure $icon): static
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

    public function placement(string $desktop, ?string $mobile = null): static
    {
        $this->placement = ['desktop' => $desktop, 'mobile' => $mobile ?? $desktop];

        return $this;
    }

    public function isPrimary(): bool
    {
        return $this->primary;
    }

    /** A record callback returns an ability name; the policy still decides permission. */
    public function authorize(string|Closure $ability): static
    {
        $this->ability = $ability;

        return $this;
    }

    /** Receives each configured Eloquent record and returns a boolean, in addition to native state guards. */
    public function applicableWhen(Closure $predicate): static
    {
        $this->applicability = $predicate;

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

    /** Present Table Create/View/Edit in a Resource Dialog; the default is a page. */
    public function dialog(bool $enabled = true): static
    {
        $this->presentation = $enabled ? 'dialog' : 'page';

        return $this;
    }

    public function panel(bool $enabled = true): static
    {
        $this->presentation = $enabled ? 'panel' : 'page';

        return $this;
    }

    /** @internal Resource container selected by dialog()/panel(). */
    public function resourcePresentation(): string
    {
        return $this->presentation;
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

    private function validate(bool $allowsPrimary): void
    {
        if ($this->group === 'HasOne.createAction' && ! $this instanceof CreateAction) {
            $this->invalid('HasOne.createAction requires CreateAction.');
        }
        if ($this instanceof RecordPickerAction || $this instanceof DetachAction || $this instanceof DissociateAction) {
            $validGroup = $this instanceof RecordPickerAction ? $this->group === 'Table.standaloneActions' : in_array($this->group, ['Table.rowActions', 'Table.bulkActions'], true);
            if (! $validGroup || $this->queued || $this->callback !== null || $this->url !== null || $this->form !== null || ($this instanceof DissociateAction ? $this->ability !== 'update' : $this->ability !== null) || $this->applicability !== null || $this->presentation !== 'page') {
                $this->invalid('Unsupported relational action configuration.');
            }
        }
        if ($this->queued && ($this->isLink() || $this->presentation !== 'page')) {
            $this->invalid('Only commands may be queued.');
        }
        if ($this->queued && $this->target === 'bulk' && ($this->form instanceof Closure || $this->values instanceof Closure)) {
            $this->invalid('Queued bulk forms and initial values must be static.');
        }

        if ($this->presentation !== 'page' && ! (($this->navigation === 'create' && $this->group === 'Table.standaloneActions') || (in_array($this->navigation, ['edit', 'show'], true) && $this->group === 'Table.rowActions'))) {
            $this->invalid('dialog()/panel() requires Table Create standalone or View/Edit row actions.');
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
        } elseif (! ($this instanceof RecordPickerAction || $this instanceof DetachAction || $this instanceof DissociateAction) && (($this->callback === null) === ($this->url === null))) {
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
        if ($this->target !== 'record' && ($this->label instanceof Closure || $this->icon instanceof Closure || $this->ability instanceof Closure)) {
            $this->invalid('Dynamic label, icon and ability require a record action.');
        }
        if ($this->applicability !== null && ($this->target === 'standalone' || $this->isLink())) {
            $this->invalid('applicableWhen() requires a record or bulk command.');
        }
        if ($this->values !== null && $this->form === null) {
            $this->invalid('fillForm() requires a parameter Form.');
        }
        if ($this->target === 'standalone' && $this->ability === null && ! $this instanceof RecordPickerAction) {
            $this->invalid('Standalone commands require an explicit authorization ability.');
        }
        if (is_string($this->ability) && trim($this->ability) === '') {
            $this->invalid('The authorization ability cannot be empty.');
        }
        if ($this->placement !== null) {
            foreach ($this->placement as $position) {
                if (! in_array($position, ['inline', 'menu'], true)) {
                    $this->invalid('placement() accepts only inline or menu.');
                }
                if ($this->primary && $position === 'menu') {
                    $this->invalid('primary() cannot use menu placement.');
                }
            }
        }
        if ($this->primary && ! $allowsPrimary) {
            $this->invalid('primary() is only supported in header groups.');
        }
        if ($this->skipUnauthorized && $this->target !== 'bulk') {
            $this->invalid('skipUnauthorizedRecords() requires a bulk action.');
        }
        if ($this->disabledUnauthorized && $this->target !== 'record' && $this->group !== 'HasOne.createAction') {
            $this->invalid('disabledWhenUnauthorized() requires a record action.');
        }
        if ($this->iconOnly && ($this->icon === null || (is_string($this->icon) && trim($this->icon) === ''))) {
            $this->invalid('iconButton() requires a non-empty icon.');
        }
    }

    private function invalid(string $reason): never
    {
        throw new InvalidArgumentException('Invalid action configuration in '.$this->group.': '.$this->name.'. '.$reason);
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

        $native = match ($this->modelOperation) {
            'delete' => ! $trashed,
            'restore', 'forceDelete' => $trashed,
            default => ! $trashed || $this->navigation === 'show',
        };
        if (! $native || $this->applicability === null) {
            return $native;
        }
        $applicable = ($this->applicability)($record);
        if (! is_bool($applicable)) {
            $this->invalid('applicableWhen() must return a boolean.');
        }

        return $applicable;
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

    public function ability(?Model $record = null): string
    {
        if ($this->ability instanceof Closure && $record === null) {
            $this->invalid('A dynamic ability requires a record.');
        }
        $ability = $this->ability instanceof Closure ? ($this->ability)($record) : ($this->ability ?? ($this->destructive ? 'runDestructiveAction' : 'runAction'));
        if (! is_string($ability) || trim($ability) === '') {
            $this->invalid('The authorization ability must be a non-empty string.');
        }

        return $ability;
    }

    public function successText(): string
    {
        return $this->successMessage ?? __('laraloop::messages.operation_completed');
    }

    public function labelText(?Model $record = null): string
    {
        if ($this->label instanceof Closure && $record === null) {
            $this->invalid('A dynamic label requires a record.');
        }
        $label = $this->label instanceof Closure ? ($this->label)($record) : ($this->label ?? $this->name);
        if (! is_string($label)) {
            $this->invalid('The label must be a string.');
        }

        return $label;
    }

    public function iconName(?Model $record = null): ?string
    {
        if ($this->icon instanceof Closure && $record === null) {
            $this->invalid('A dynamic icon requires a record.');
        }
        $icon = $this->icon instanceof Closure ? ($this->icon)($record) : $this->icon;
        if (($this->icon instanceof Closure && ! is_string($icon)) || ($this->iconOnly && ($icon === null || trim($icon) === ''))) {
            $this->invalid('The icon must be a string, non-empty for iconButton().');
        }

        return $icon;
    }

    /** @return array{key:string, label:string, icon:?string, iconOnly:bool, primary:bool, destructive:bool, target:string, placement:array{desktop:string, mobile:string}} */
    public function presentation(?Model $record = null): array
    {
        return ['key' => $this->name, 'label' => $this->labelText($record), 'icon' => $this->iconName($record), 'iconOnly' => $this->iconOnly, 'primary' => $this->primary, 'destructive' => $this->destructive, 'target' => $this->target, 'placement' => $this->resolvedPlacement()];
    }

    /** @return array{desktop:string, mobile:string} */
    private function resolvedPlacement(): array
    {
        if ($this->placement !== null) {
            return $this->placement;
        }
        $inline = $this->primary || $this->group === 'Table.bulkActions'
            || ($this->group === 'Table.rowActions' && in_array($this->navigation, ['show', 'edit'], true));

        return ['desktop' => $inline ? 'inline' : 'menu', 'mobile' => $this->primary ? 'inline' : 'menu'];
    }

    /** @return array{title:string, description:string, confirmLabel:string, cancelLabel:string}|null */
    public function dialogData(?Model $record = null, ?bool $hasForm = null, ?string $label = null): ?array
    {
        if (! ($hasForm ?? $this->hasForm()) && ! $this->confirmation) {
            return null;
        }
        $label ??= $this->labelText($record);

        return [
            'title' => $this->dialogTitle ?? $label,
            'description' => $this->dialogDescription ?? ($this->confirmation ? __('laraloop::messages.confirm_operation') : ''),
            'confirmLabel' => $this->confirmLabel ?? $label,
            'cancelLabel' => $this->cancelLabel ?? __('laraloop::messages.cancel'),
        ];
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
                    throw ValidationException::withMessages(['_action' => __('laraloop::messages.operation_failed')]);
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
