<?php

declare(strict_types=1);

namespace Laraloop\Accounts;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Laraloop\Forms\Data\FormData;
use Laraloop\Forms\Fields\Password as PasswordField;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use LogicException;

final class PasswordForm extends AccountForm
{
    protected const KEY = 'password';

    protected function defaultForm(FormContext $context, Account $account): Form
    {
        return Form::make()->schema([
            PasswordField::make('current_password')->label(__('laraloop::messages.account_current_password'))->autocomplete('current-password'),
            PasswordField::make('password')->label(__('laraloop::messages.account_new_password')),
            PasswordField::make('password_confirmation')->label(__('laraloop::messages.account_password_confirmation')),
        ]);
    }

    public function clearOnFinish(): array
    {
        return ['current_password', 'password', 'password_confirmation'];
    }

    public function data(FormContext $context, Account $account): FormData
    {
        return $this->getForm($context, $account)->toData($context, []);
    }

    public function validate(FormContext $context, Account $account): array
    {
        $request = $context->request ?? throw new LogicException('Account validation requires a request.');
        $panel = $context->panel ?? throw new LogicException('Account requires a Panel.');
        $input = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password:'.$panel->guard()],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
            'password_confirmation' => ['required', 'string'],
        ], [], [
            'current_password' => __('laraloop::messages.account_current_password'),
            'password' => __('laraloop::messages.account_new_password'),
            'password_confirmation' => __('laraloop::messages.account_password_confirmation'),
        ]);

        parent::validate($context, $account);

        return $input;
    }

    public function save(FormContext $context, Account $account, array $data): bool
    {
        $user = $context->record;
        if (! $user instanceof Authenticatable) {
            throw new LogicException('Password requires an authenticated model.');
        }
        $user->setAttribute($user->getAuthPasswordName(), Hash::make($data['password']));
        if (! $user->save()) {
            return false;
        }
        if ($user instanceof CanResetPassword) {
            $panel = $context->panel ?? throw new LogicException('Account requires a Panel.');
            $broker = Password::broker($panel->passwordBroker());
            if (! $broker instanceof PasswordBroker) {
                throw new LogicException('Account requires the native Laravel password broker for token invalidation.');
            }
            $broker->deleteToken($user);
        }

        return true;
    }
}
