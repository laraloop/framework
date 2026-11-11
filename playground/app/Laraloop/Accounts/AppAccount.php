<?php

declare(strict_types=1);

namespace App\Laraloop\Accounts;

use App\Models\User;
use Illuminate\Validation\Rule;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\AccountForm;
use Laraloop\Accounts\AppearanceForm;
use Laraloop\Accounts\LanguageForm;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Layouts\FormLayout;
use Laraloop\Layouts\Tab;
use Laraloop\Layouts\Tabs;

final class AppAccount extends Account
{
    public function forms(FormContext $context): array
    {
        $record = $context->record ?? throw new \InvalidArgumentException('Account profile requires a record.');

        return [ProfileForm::make()->form(Form::make()->maxWidth(640)->schema([
            Tabs::make('profile')->schema([
                Tab::make('personal')->label(__('demo.account_personal'))->schema([
                    FormLayout::make()->direction('horizontal-labels')->schema([
                        Text::make('name')->label(__('demo.account_name'))->rules(['required', 'max:255']),
                    ]),
                ]),
                Tab::make('contact')->label(__('demo.account_contact'))->schema([
                    FormLayout::make()->direction('horizontal-labels')->schema([
                        Text::make('email')->label(__('demo.account_email'))->rules([
                            'required', 'email', 'max:255', Rule::unique($record::class, 'email')->ignore($record),
                        ]),
                    ]),
                ]),
            ]),
        ])),
            AccountForm::make('work')->label(__('demo.account_work'))->form(Form::make()->maxWidth(null)->schema([
                Text::make('company')->label(__('demo.account_company'))->description(__('demo.account_company_description'))->rules(['nullable', 'string', 'max:255']),
            ]))->saveUsing(function (User $user, array $data): bool {
                if (array_key_exists('company', $data)) {
                    $user->company = $data['company'];
                }

                return $user->save();
            }),
            PasswordForm::make(), LanguageForm::make(), AppearanceForm::make(),
        ];
    }

    public function locales(): array
    {
        return ['en' => 'English', 'it' => 'Italiano'];
    }
}
