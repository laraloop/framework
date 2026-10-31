<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use Illuminate\Validation\Rule;
use Laraloop\Forms\Fields\Password;
use Laraloop\Forms\Fields\Select;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

class Account
{
    final public function __construct() {}

    public static function make(): static
    {
        return new static;
    }

    public function profileForm(FormContext $context): Form
    {
        $record = $context->record ?? throw new \InvalidArgumentException('Account profile requires a record.');

        return Form::make()->schema([
            Text::make('name')->label(__('laraloop::messages.account_name'))->rules(['required', 'max:255']),
            Text::make('email')->label(__('laraloop::messages.account_email'))->rules([
                'required', 'email', 'max:255', Rule::unique($record::class, 'email')->ignore($record),
            ]),
        ]);
    }

    public function passwordForm(FormContext $context): Form
    {
        return Form::make()->schema([
            Password::make('current_password')->label(__('laraloop::messages.account_current_password'))->autocomplete('current-password'),
            Password::make('password')->label(__('laraloop::messages.account_new_password')),
            Password::make('password_confirmation')->label(__('laraloop::messages.account_password_confirmation')),
        ]);
    }

    public function languageForm(FormContext $context): ?Form
    {
        return $this->locales() === [] ? null : Form::make()->schema([
            Select::make('locale')->label(__('laraloop::messages.account_language'))->options($this->locales())->rules(['required']),
        ]);
    }

    /** @return array<string, string> */
    public function locales(): array
    {
        return [];
    }
}
