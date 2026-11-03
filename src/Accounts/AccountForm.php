<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\BelongsTo;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use LogicException;

class AccountForm
{
    protected const KEY = '';

    private ?string $label = null;

    private ?Form $form = null;

    private ?Closure $save = null;

    final public function __construct(public readonly string $key)
    {
        if (! preg_match('/^[a-z][a-z0-9-]*$/D', $key) || (static::KEY !== '' && $key !== static::KEY)) {
            throw new InvalidArgumentException('AccountForm requires a URL-safe key.');
        }
    }

    public static function make(string $key = ''): static
    {
        return new static(static::KEY === '' ? $key : static::KEY);
    }

    public function label(string $label): static
    {
        if (trim($label) === '') {
            throw new InvalidArgumentException('AccountForm label must not be empty.');
        }
        $this->label = $label;

        return $this;
    }

    public function form(Form $form): static
    {
        $this->form = $form;

        return $this;
    }

    /**
     * @template TUser of Model
     *
     * @param  Closure(TUser, array<string, mixed>): bool  $callback
     */
    public function saveUsing(Closure $callback): static
    {
        if (static::KEY !== '') {
            throw new InvalidArgumentException('Predefined Account Forms cannot replace their save command.');
        }
        $this->save = $callback;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label ?? (static::KEY !== '' ? __('laraloop::messages.account_'.static::KEY.'_label') : throw new InvalidArgumentException('Custom AccountForm requires a label.'));
    }

    public function description(): ?string
    {
        return static::KEY === '' ? null : Lang::string('laraloop::messages.account_'.static::KEY.'_description');
    }

    public function submitLabel(): string
    {
        return __('laraloop::messages.account_'.(static::KEY === '' ? 'custom' : static::KEY).'_save');
    }

    public function successMessage(): string
    {
        return __('laraloop::messages.account_'.(static::KEY === '' ? 'custom' : static::KEY).'_saved');
    }

    /** @return list<string> */
    public function clearOnFinish(): array
    {
        return [];
    }

    public function getForm(FormContext $context, Account $account): Form
    {
        return $this->form ?? $this->defaultForm($context, $account);
    }

    protected function defaultForm(FormContext $context, Account $account): Form
    {
        throw new InvalidArgumentException('Custom AccountForm requires a Form.');
    }

    public function assertComplete(FormContext $context, Account $account): void
    {
        $this->getLabel();
        if (static::KEY === '' && $this->save === null) {
            throw new InvalidArgumentException('Custom AccountForm requires saveUsing.');
        }
        $form = $this->getForm($context, $account);
        if ($form->getActions($context) !== []) {
            throw new InvalidArgumentException('Resource Actions are not supported in Account.');
        }
        foreach ($form->fields($context) as $field) {
            if ($field instanceof BelongsTo) {
                throw new InvalidArgumentException('BelongsTo requires a Resource context.');
            }
        }
    }

    public function data(FormContext $context, Account $account): FormData
    {
        return $this->getForm($context, $account)->toData($context);
    }

    /** @return array<string, mixed> */
    public function validate(FormContext $context, Account $account): array
    {
        $request = $context->request ?? throw new LogicException('Account validation requires a request.');

        return $this->getForm($context, $account)->validate($context, $request->all());
    }

    /** @param array<string, mixed> $data */
    public function save(FormContext $context, Account $account, array $data): bool
    {
        $result = ($this->save ?? throw new InvalidArgumentException('Missing saveUsing.'))($context->record, $data);
        if (! is_bool($result)) {
            throw new InvalidArgumentException('AccountForm saveUsing must return bool.');
        }

        return $result;
    }
}
