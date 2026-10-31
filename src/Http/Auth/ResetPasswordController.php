<?php

declare(strict_types=1);

namespace Laraloop\Http\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Auth\AuthUrls;
use Laraloop\Panels\PanelRegistry;
use LogicException;
use RuntimeException;

final class ResetPasswordController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly AuthUrls $urls, private readonly AuthPageData $pages) {}

    public function create(Request $request, string $token): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));

        return Inertia::render('Auth/ResetPassword', [
            ...$this->pages->forPanel($panel, $request, 'password.update'),
            'token' => $token,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $login = $this->urls->requiredLogin($panel, $request);
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);
        $status = Password::broker($panel->passwordBroker())->reset($credentials, function (CanResetPassword $user, string $password): void {
            if (! $user instanceof Model || ! $user instanceof Authenticatable) {
                throw new LogicException('Panel password recovery requires an Eloquent authenticatable user.');
            }
            $user->forceFill([$user->getAuthPasswordName() => Hash::make($password)]);
            $user->setRememberToken(Str::random(60));
            if (! $user->save()) {
                throw new RuntimeException('Password reset could not be saved.');
            }
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['auth' => __('laraloop::messages.auth_invalid_token')]);
        }

        return redirect($login)->with('status', __('laraloop::messages.auth_password_reset'));
    }
}
