<?php

declare(strict_types=1);

namespace Laraloop\Http;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Accounts\Account;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;
use Laraloop\Notifications\Notification;
use Laraloop\Panels\Panel;
use Laraloop\Panels\PanelRegistry;
use LogicException;
use RuntimeException;

final class AccountController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly PanelPageData $pages) {}

    /** @return array{Panel, Account, Model&Authenticatable, FormContext} */
    private function context(Request $request): array
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $account = $panel->account();
        abort_if($account === null, 404);
        $user = $request->user($panel->guard());
        if (! $user instanceof Model) {
            throw new LogicException('Account requires an authenticated Eloquent model.');
        }

        return [$panel, $account, $user, new FormContext('edit', record: $user, request: $request, panel: $panel)];
    }

    public function show(Request $request): Response
    {
        [$panel, $account, $user, $context] = $this->context($request);
        $language = $this->languageForm($account, $context);
        $languageData = $language?->toData($context);
        if ($languageData !== null) {
            $locales = $account->locales();
            $preferred = $user->getAttribute('locale');
            $languageData->values['locale'] = is_string($preferred) && array_key_exists($preferred, $locales)
                ? $preferred : (array_key_exists($panel->locale(), $locales) ? $panel->locale() : null);
        }
        $submit = fn (string $form) => ['method' => 'patch', 'url' => route("laraloop.{$panel->key()}.account.{$form}.update", absolute: false)];

        return Inertia::render('Account', [
            ...$this->pages->forPanel($panel),
            'forms' => [
                'profile' => ['form' => $account->profileForm($context)->toData($context)->toArray(), 'submit' => $submit('profile')],
                // All password command inputs are transient, including custom schema fields.
                'password' => ['form' => $account->passwordForm($context)->toData($context, [])->toArray(), 'submit' => $submit('password')],
                'language' => $languageData === null ? null : ['form' => $languageData->toArray(), 'submit' => $submit('language')],
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        [$panel, $account, $user, $context] = $this->context($request);
        $form = $account->profileForm($context);
        $validated = $this->validate($form, $context, $request, 'laraloopAccountProfile');
        $previousEmail = $user instanceof MustVerifyEmail ? $user->getEmailForVerification() : null;
        $form->fill($context, $validated);
        if ($user instanceof MustVerifyEmail && $previousEmail !== $user->getEmailForVerification()) {
            // Laravel's markEmailAsUnverified() already persists the filled profile.
            $this->requireSaved($user->markEmailAsUnverified());
            $user->sendEmailVerificationNotification();
        } else {
            $this->requireSaved($user->save());
        }

        return $this->saved($panel, 'profile');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        [$panel, $account, $user, $context] = $this->context($request);
        $input = $request->validateWithBag('laraloopAccountPassword', [
            'current_password' => ['bail', 'required', 'string', 'current_password:'.$panel->guard()],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
            'password_confirmation' => ['required', 'string'],
        ], [], [
            'current_password' => __('laraloop::messages.account_current_password'),
            'password' => __('laraloop::messages.account_new_password'),
            'password_confirmation' => __('laraloop::messages.account_password_confirmation'),
        ]);
        $this->validate($account->passwordForm($context), $context, $request, 'laraloopAccountPassword');
        $user->setAttribute($user->getAuthPasswordName(), Hash::make($input['password']));
        $this->requireSaved($user->save());
        if ($user instanceof CanResetPassword) {
            $broker = Password::broker($panel->passwordBroker());
            if (! $broker instanceof PasswordBroker) {
                throw new LogicException('Account requires the native Laravel password broker for token invalidation.');
            }
            $broker->deleteToken($user);
        }

        return $this->saved($panel, 'password');
    }

    public function updateLanguage(Request $request): RedirectResponse
    {
        [$panel, $account, $user, $context] = $this->context($request);
        $form = $this->languageForm($account, $context);
        abort_if($form === null, 404);
        $input = $request->validateWithBag('laraloopAccountLanguage', [
            'locale' => ['required', 'string', Rule::in(array_keys($account->locales()))],
        ], [], ['locale' => __('laraloop::messages.account_language')]);
        $this->validate($form, $context, $request, 'laraloopAccountLanguage');
        $user->setAttribute('locale', $input['locale']);
        $this->requireSaved($user->save());
        app()->setLocale($input['locale']);

        return $this->saved($panel, 'language');
    }

    private function languageForm(Account $account, FormContext $context): ?Form
    {
        $form = $account->languageForm($context);
        if ($account->locales() === []) {
            if ($form !== null) {
                throw new LogicException('Account languageForm requires offered locales.');
            }

            return null;
        }
        if ($form === null || ! in_array('locale', array_map(fn ($field) => $field->name, $form->fields($context)), true)) {
            throw new LogicException('Account languageForm must include locale when locales are offered.');
        }

        return $form;
    }

    /** @return array<string, mixed> */
    private function validate(Form $form, FormContext $context, Request $request, string $bag): array
    {
        try {
            return $form->validate($context, $request->all());
        } catch (ValidationException $exception) {
            throw $exception->errorBag($bag);
        }
    }

    private function requireSaved(bool $saved): void
    {
        if (! $saved) {
            throw new RuntimeException('Account could not be saved.');
        }
    }

    private function saved(Panel $panel, string $form): RedirectResponse
    {
        Notification::make(__('laraloop::messages.account_'.$form.'_saved'))->success()->toast();

        return redirect()->route("laraloop.{$panel->key()}.account.show");
    }
}
