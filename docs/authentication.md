# Panel authentication

[Package guide](../README.md)

## Panel authentication

Authentication uses Laravel session guards; access still requires the `accessLaraloopPanel`
Gate and the Resource policies. Existing Panels keep host authentication by default.
To opt in, configure the Panel class and declare its home explicitly:

```php
class AuthenticationPanel extends \Laraloop\Panels\Panel
{
    protected static string $key = 'app:panel:auth';
    protected static string $path = 'auth';
    protected static string $guard = 'web';
    protected static bool $login = true;
    protected static bool $passwordReset = true;
    // protected static ?string $passwordBroker = 'users';

    public function label(): string { return 'Administration'; }
    public function homeUrl(): string { return url('/auth/posts'); }
    public function resources(): array { return [PostResource::make()]; }
}
```

Register the Panel in `PanelRegistry` as above. Login and recovery default to `false` and
can be enabled independently. The broker defaults to `auth.defaults.passwords`, independently
of the guard. Configure providers, brokers and mail transport using Laravel's normal settings.
`homeUrl()` is required when using package login; the base implementation throws when used,
so existing host Panels need no new method. Login consumes only a local `url.intended`, or
returns to this home, and regenerates the session. A successful login does not grant Panel access.

Enabled routes are GET/POST `/auth/login`, POST `/auth/logout`, GET/POST
`/auth/forgot-password`, GET `/auth/reset-password/{token}?email=...` and POST
`/auth/reset-password`. Route names use `laraloop.{panel-key}.auth.{operation}`.
Resource slugs `login`/`logout` are reserved when login is enabled, and
`forgot-password`/`reset-password` when recovery is enabled. Registration rejects collisions.
GET logout does not sign anyone out. Authenticated users cannot submit another identity through
these forms; package login checks Panel access and returns them home. Logout remains available
when Panel access has been revoked.

For an existing host login, leave `$login = false` and optionally override these methods:

```php
public function loginUrl(): ?string { return route('login'); }
public function logoutUrl(): ?string { return route('logout'); }
```

The generated Panel login takes precedence when enabled. Otherwise, `loginUrl()` precedes
Laravel's current guest redirect callback; there is no hardcoded `/login` fallback. Recovery
without package login requires a resolvable host login destination before a link is sent.
Logout uses the package route when enabled, otherwise `logoutUrl()`; with neither, the shell
shows no logout command. Host endpoints belong to the same web application/session, not an SSO
protocol. The shell posts a normal CSRF-protected form, so a host endpoint may return Blade.
After recovery the host login should display Laravel's `session('status')` flash message.

Recovery requires an Eloquent authenticatable model implementing `CanResetPassword` and
supporting Laravel notifications, normally through `Illuminate\Notifications\Notifiable`.
No Laraloop User or authentication tables are introduced. The native broker owns token creation,
throttling, expiry and consumption. The reset callback hashes the password, renews the remember
token, checks that Eloquent save succeeds and emits `PasswordReset`. It does not log the user in.
The existing Laravel token/session sharing rules apply across Panels using the same services;
this does not promise concurrent-reset guarantees beyond the broker or revoke every device.

The package sends its own per-instance notification through the broker callback and emits
`PasswordResetLinkSent` after delivery to the notification transport. It does **not** invoke an
host override of `sendPasswordResetNotification()` or modify native ResetPassword static callbacks.
The notification body uses `laraloop::messages` EN/IT with normal Laravel overrides, the Panel
locale and the selected broker's expiry (Laravel's 60-minute default when `expire` is absent or
null). The native Laravel mail template's link help and footer use standard JSON translations:
the package supplies Italian defaults, and the host's `lang/it.json` takes precedence. These
native keys are shared with other Laravel notifications rendered by the host, not scoped to
Laraloop. Reset links use the configured `app.url` origin, not an arbitrary Host header; configure
the host's trusted hosts and application URL correctly. No queue is imposed.
Other user persistence providers and real mail transports require their own qualification.

Each login, recovery and reset POST allows five submissions per minute, keyed by operation,
guard/broker, normalized email and IP. Panels sharing a service share the limit. Throttling is a
normal translated form error with retry headers; broker throttling remains separate. Recovery
always confirms the same public result for sent, unknown-account and broker-throttled requests.
Transport exceptions remain failures. Laravel validates input and `Password::defaults()` controls
new password strength. Validation translations remain the host's Laravel catalogs.

Auth pages use the compiled Inertia/Astryx bootstrap, with no Resource schema or extra host setup.
Auth/protected/Panel boundaries restart the document through Inertia's version protocol. JSON
Dialog/lookup requests still receive 401/419 and never replay a write. Password fields use native
autocomplete, have no Inertia remember key and clear after submission; Laravel's standard secret
field exclusions prevent password flash. Registration, MFA, remember-me and inline account
creation are outside this API. Personal settings use the separate Account opt-in below.
