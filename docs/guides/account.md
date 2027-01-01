# Account

Account provides personal settings for the authenticated Panel user. It does not require a User Resource.

## Enable Account

Add this import and method to your Panel class:

```php
use Laraloop\Accounts\Account;

public function account(): ?Account
{
    return Account::make();
}
```

With a Panel path of `admin`, the Account link opens `/admin/account`, then redirects to the first Form. The default Forms are Profile at `/admin/account/profile` and Password at `/admin/account/password`.

The user comes from the Panel guard, and all requests require Panel access. The default profile edits `name` and `email` on your Eloquent user. The `account` Resource slug is reserved while Account is enabled.

## Add a personal Form

For an optional company name, add a nullable string column named `company` to your users table. Create `app/Laraloop/AppAccount.php`:

```php
<?php

namespace App\Laraloop;

use App\Models\User;
use Laraloop\Accounts\Account;
use Laraloop\Accounts\AccountForm;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\Fields\Text;
use Laraloop\Forms\Form;
use Laraloop\Forms\FormContext;

class AppAccount extends Account
{
    public function forms(FormContext $context): array
    {
        return [
            ProfileForm::make(),
            AccountForm::make('work')
                ->label('Work')
                ->form(Form::make()->schema([
                    Text::make('company')->label('Company')->rules(['nullable', 'max:255']),
                ]))
                ->saveUsing(function (User $user, array $data): bool {
                    if (array_key_exists('company', $data)) {
                        $user->company = $data['company'];
                    }

                    return $user->save();
                }),
            PasswordForm::make(),
        ];
    }
}
```

Return `AppAccount::make()` from the Panel's `account()` method instead of `Account::make()`. The new Form is available at `/admin/account/work`.

The callback receives the authenticated model and validated Field data. It owns assignment and saving: return true after success, false for a failed save, or throw a Laravel `ValidationException` for Field errors. There is no automatic fill or save for a custom AccountForm.

## Choose Forms and order

`forms()` replaces the collection. Return a nonempty list with unique keys using lowercase letters, digits and hyphens, starting with a letter. Omitted Forms and unknown keys return 404.

`ProfileForm`, `PasswordForm` and `LanguageForm` have fixed keys and save behavior. You may replace their schema with `form(Form::make()->schema([...]))` or change their label, but cannot replace their save callback.

Account reuses ordinary Fields and compatible layouts. Resource-dependent relation selectors and Resource Form Actions are not supported. Moving to another Account Form discards its unsaved draft and errors.

## Language preference

Add a nullable string `locale` attribute to the user model, then override `locales()` in an Account subclass:

```php
public function locales(): array
{
    return ['en' => 'English', 'it' => 'Italiano'];
}
```

The default collection adds Language automatically when this map is nonempty. If you override `forms()` as above, import `Laraloop\Accounts\LanguageForm` and add `LanguageForm::make()` where you want it.

An allowed user preference overrides the Panel locale. Other values fall back to the Panel locale without rewriting the stored preference. With the default empty map, Account does not read or write a locale attribute. See [Localization](localization.md).

## Appearance

Let each user choose Sage or Ocean for this Panel on their device. Start with the enabled Account above and [register Ocean and select it as the Panel default](theming.md#use-the-compiled-preset). Add this method to `app/Laraloop/AdminPanel.php`.

```php
public function availableThemes(): array
{
    return [
        'laraloop:sage' => 'Sage',
        'app:ocean' => 'Ocean',
    ];
}
```

The standard Account adds Appearance at `/admin/account/appearance` when the Panel offers themes. An empty map leaves it out. If your Account supplies its own collection, choose the position explicitly. For example, in `app/Laraloop/AppAccount.php`, place Appearance between Profile and Password. Keep any other Forms you want to offer.

```php
use Laraloop\Accounts\AppearanceForm;
use Laraloop\Accounts\PasswordForm;
use Laraloop\Accounts\ProfileForm;
use Laraloop\Forms\FormContext;

public function forms(FormContext $context): array
{
    return [
        ProfileForm::make(),
        AppearanceForm::make(),
        PasswordForm::make(),
    ];
}
```

Open Appearance, select **Sage** and switch the color mode to **Dark**. Dark applies immediately. The Panel keeps Ocean until you click **Save theme**. Reload to see Sage and Dark again. The browser remembers the theme for this user across Panels that offer it. It remembers Light, Dark or System for the Panel on this device across users. A fresh browser starts the same user on Ocean and System.

Choose **Panel default** and save to remove the personal choice. The Panel returns to Ocean, keeps Dark and follows future changes to the default. Choosing **Ocean** explicitly and saving pins Ocean while the Panel offers it, even if the default changes. A Panel that does not offer the saved theme uses its own default. The choice is still available when you return to a Panel that offers it.

Appearance works with the ordinary users table. For a language choice saved on the user model, see [Language preference](account.md#language-preference).

## Profile and password behavior

Profile fills only declared participating Fields. If your user implements Laravel's `MustVerifyEmail`, changing the verification email marks it unverified and sends the native verification notification after a successful save. Supply the host verification routes and mail services.

Password requires the current password, a new password satisfying Laravel's defaults, and matching confirmation. It hashes the new password before saving and clears the standard password inputs after submission, including validation failure. Configure the Panel's password broker to match the user provider: after a successful save, reset tokens are removed for users supporting password reset. This does not revoke every device session.

These standard Account protections are distinct from the ordinary [Password Field](fields.md#password), which does not hash values itself.
