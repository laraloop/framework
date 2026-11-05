# Account Settings

[Package guide](../README.md)

## Account Settings

Account is opt-in and independent of package login. Return an Account definition from the Panel:

```php
use Laraloop\Accounts\Account;

public function account(): ?Account
{
    return Account::make();
}
```

This adds a translated Account link to the TopNav. `/account` redirects to the first declared
Form; `/account/{form}` shows only that Form. Defaults are Profile (Name/Email) and Password.
All reads and writes use the Panel guard's authenticated Eloquent user and Panel Gate, never a
submitted user ID. The `account` Resource slug is reserved only when Account is enabled. No User
Resource, package user table or migration is required.

Override `forms(FormContext): array` to declare an ordered collection:

```php
use App\Models\User;
use Laraloop\Accounts\{Account, AccountForm, ProfileForm, PasswordForm, LanguageForm};
use Laraloop\Forms\{Form, FormContext};
use Laraloop\Forms\Fields\Text;

final class AppAccount extends Account
{
    public function forms(FormContext $context): array
    {
        return [
            ProfileForm::make(),
            AccountForm::make('work')->label(__('Work'))
                ->form(Form::make()->maxWidth(null)->schema([
                    Text::make('company')->label(__('Company'))->rules(['nullable', 'max:255']),
                ]))
                ->saveUsing(function (User $user, array $data): bool {
                    if (array_key_exists('company', $data)) {
                        $user->company = $data['company'];
                    }
                    return $user->save();
                }),
            PasswordForm::make(),
            LanguageForm::make(),
        ];
    }

    public function locales(): array
    {
        return ['en' => 'English', 'it' => 'Italiano'];
    }
}
```

Return `AppAccount::make()` from the Panel. The host owns the `company` and nullable `locale`
attributes. The collection must be a nonempty list, with unique keys matching `[a-z][a-z0-9-]*`.
Custom definitions require a nonempty label, a Form and a save callback. The callback receives
the current authenticated model and only validated Field data; it owns persistence entirely.
There is no implicit fill or save. Return `true` only after success, `false` for a failed save,
or throw Laravel `ValidationException` for field errors. False saves do not produce success feedback.

`ProfileForm`, `PasswordForm` and `LanguageForm` keep their fixed keys and commands. Their
`form(Form)` and `label(string)` can be customized; `saveUsing()` is rejected. Omitting a
Form removes its GET/PATCH access (404), as does an unknown key. Defaults and custom Forms
share the same generic controller and `laraloopAccount` error bag.

Definitions receive an edit FormContext with user, Request and Panel, without Resource/Relation.
Existing Fields, compatible extensions and layouts are reused, including root Tabs local to the
active Form. Resource-dependent BelongsTo lookups and CRUD `Form::actions()` are rejected.
There are no schema merges, handler registries or automatic custom persistence.

`locales()` defaults to `[]`: Language is omitted and no locale attribute is read or written.
A nonempty map adds Language to the default collection. An explicit collection can omit
Language while retaining the user preference. An included LanguageForm requires offered locales
and a `locale` Field; only offered codes can be saved, even with a customized schema.
The effective locale is an allowed user preference, otherwise `Panel::locale()`; invalid stored
preferences are not rewritten on reads. The initial Select uses an allowed preference or offered
Panel fallback, otherwise stays unselected. Other Panels apply the preference only if they offer it.

Navigation uses native Astryx Tab links and Inertia GET visits. Only the active Form is serialized
and mounted. Leaving a Form discards drafts and errors; no prompt or draft cache is added.
PATCH returns to the same Form, preserving values on validation errors and confirming defaults
after success. Language feedback uses the saved locale. `maxWidth(null)` imposes no additional
width limit; a positive integer sets that Form's limit. Password inputs are cleared after each
completed submission, including validation errors.

Profile validates and fills only declared participating Fields. For `MustVerifyEmail` users,
changing `getEmailForVerification()` calls `markEmailAsUnverified()` as the save operation, then
sends the native verification notification only after success. Unchanged email or users without
that contract do not trigger verification. The host must supply its verification routes and mail
services. Failed saves never produce success or dependent notification/token effects; later
transport/broker errors follow Laravel, with no distributed rollback or automatic retry.

Password always requires the current credential on the Panel guard, a new string satisfying
Laravel `Password::defaults()`, and matching confirmation, even if its schema is replaced.
Additional schema rules also apply. It saves only `Hash::make()` of the new password at the model's
`getAuthPasswordName()` attribute; extra schema Fields are not filled into the model. After save,
`CanResetPassword` users have their token deleted through the Panel's configured native Laravel
password broker. Configure a broker matching the user provider even if package recovery is off.
This is not a token reset and emits no `PasswordReset` event or additional device/session revocation.

The ordinary Field catalog now includes `Laraloop\Forms\Fields\Password`:

```php
Password::make('current_password')->autocomplete('current-password');
Password::make('password'); // new-password autocomplete by default
```

Password uses native Astryx TextInput, shared label/description/labelTooltip/validation metadata,
and a structural string rule. It never reads the model attribute for presentation and always
serializes an empty initial string, including explicit initial values. It does not hash on fill;
a Resource use needs appropriate host persistence. Account's three standard password inputs start
empty, clear after each submission (including validation failure), and are not flashed or remembered
in frontend history/storage. Arbitrary custom secret fields are outside this guarantee.
