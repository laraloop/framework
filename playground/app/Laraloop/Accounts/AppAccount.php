<?php

declare(strict_types=1);

namespace App\Laraloop\Accounts;

use Illuminate\Validation\Rule;
use Laraloop\Accounts\Account;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

final class AppAccount extends Account
{
    public function profileForm(FormContext $context): Form
    {
        $record = $context->record ?? throw new \InvalidArgumentException('Account profile requires a record.');

        return Form::make()->maxWidth(640)->schema([
            Tabs::make('profile')->schema([
                Tab::make('personal')->label(__('demo.account_personal'))->schema([
                    FormLayout::make()->direction('horizontal-labels')->schema([
                        Text::make('name')->label(__('demo.account_name'))->rules(['required', 'max:255']),
                        Text::make('email')->label(__('demo.account_email'))->rules([
                            'required', 'email', 'max:255', Rule::unique($record::class, 'email')->ignore($record),
                        ]),
                    ]),
                ]),
                Tab::make('work')->label(__('demo.account_work'))->schema([
                    Text::make('company')->label(__('demo.account_company'))->description(__('demo.account_company_description'))->rules(['nullable', 'max:255']),
                ]),
            ]),
        ]);
    }

    public function locales(): array
    {
        return ['en' => 'English', 'it' => 'Italiano'];
    }
}
