# Authentication

Laraloop uses your application's Laravel session guards and users. You can use its login pages or keep your existing host login. Authentication and [authorization](authorization.md) remain separate.

## Enable Panel login

In your [Panel class](panels.md), set these properties and define a reachable home:

```php
protected static string $guard = 'web';

protected static bool $login = true;

public function homeUrl(): string
{
    return url('/admin/posts');
}
```

For a Panel whose path is `admin`, open `/admin/login`. The application needs an existing user, working session storage and a configured `web` guard. Successful login regenerates the session, then uses a local intended URL or the Panel home. The access Gate and model policies still apply.

Login is disabled by default. When enabled, the shell provides logout through a CSRF-protected POST to `/admin/logout`; a GET request does not log the user out. Logout remains available when Panel access has been revoked.

## Use your host login

Leave `$login` false and point the Panel to your application's named routes:

```php
public function loginUrl(): ?string
{
    return route('login');
}

public function logoutUrl(): ?string
{
    return route('logout');
}
```

These routes must exist in the same web application and use the appropriate session guard. The shell submits logout as a normal POST, so the response may be a Blade page. Without a logout destination, no logout command is shown.

Package login takes precedence when enabled. Otherwise `loginUrl()` takes precedence over Laravel's guest redirect callback. There is no implicit `/login` fallback or SSO integration.

## Password recovery

Add the following properties to the Panel to enable recovery with your configured Laravel broker:

```php
protected static bool $passwordReset = true;

protected static ?string $passwordBroker = 'users';
```

The broker name must exist in `config/auth.php` and match the user provider. When omitted, it uses `auth.defaults.passwords`, independently of the Panel guard. Configure mail delivery, the broker's token storage and `APP_URL` in your Laravel application. Users need Laravel's `CanResetPassword` contract and notification support.

For an `admin` Panel, recovery uses `/admin/forgot-password` and `/admin/reset-password/{token}`. Login and recovery can be enabled independently; recovery with host login needs a resolvable host login URL. After a successful reset the user signs in again.

Laravel's broker owns token expiry, throttling and consumption. Laraloop sends a Panel-specific reset notification using the configured application origin. It does not invoke a host override of `sendPasswordResetNotification()`. Password strength follows Laravel's `Password::defaults()` rule.

Login, recovery and reset submissions are limited to five per minute for the relevant service, email and IP. The recovery response does not disclose whether an account exists. Mail failures remain failures; configure and qualify your delivery transport before use.

## Route names and boundaries

The Resource slugs `login` and `logout` are reserved when login is enabled; `forgot-password` and `reset-password` are reserved when recovery is enabled. Avoid them in Resource registrations.

Panel authentication does not add registration, MFA, remember-me or user tables. Use your Laravel application for those flows. Personal profile and password changes are available through [Account](account.md).
