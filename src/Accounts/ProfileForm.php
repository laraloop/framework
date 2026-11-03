<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Validation\Rule;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

final class ProfileForm extends AccountForm
{
    protected const KEY = 'profile';

    protected function defaultForm(FormContext $context, Account $account): Form
    {
        $record = $context->record ?? throw new \InvalidArgumentException('Account profile requires a record.');

        return Form::make()->schema([
            Text::make('name')->label(__('laraloop::messages.account_name'))->rules(['required', 'max:255']),
            Text::make('email')->label(__('laraloop::messages.account_email'))->rules([
                'required', 'email', 'max:255', Rule::unique($record::class, 'email')->ignore($record),
            ]),
        ]);
    }

    public function save(FormContext $context, Account $account, array $data): bool
    {
        $user = $context->record ?? throw new \LogicException('Account requires a record.');
        $previousEmail = $user instanceof MustVerifyEmail ? $user->getEmailForVerification() : null;
        $this->getForm($context, $account)->fill($context, $data);
        if ($user instanceof MustVerifyEmail && $previousEmail !== $user->getEmailForVerification()) {
            // Laravel already saves the filled profile when marking the address unverified.
            $saved = $user->markEmailAsUnverified();
            if ($saved) {
                $user->sendEmailVerificationNotification();
            }

            return $saved;
        }

        return $user->save();
    }
}
