<?php

declare(strict_types=1);

namespace Laraloop\Http\Auth;

use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Auth\AuthUrls;
use Laraloop\Auth\ResetPasswordNotification;
use Laraloop\Panels\PanelRegistry;
use LogicException;

final class ForgotPasswordController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly AuthUrls $urls, private readonly AuthPageData $pages) {}

    public function create(Request $request): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));

        return Inertia::render('Auth/ForgotPassword', $this->pages->forPanel($panel, $request, 'password.email'));
    }

    public function store(Request $request): RedirectResponse
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $this->urls->requiredLogin($panel, $request);
        $credentials = $request->validate(['email' => ['required', 'email']]);
        $status = Password::broker($panel->passwordBroker())->sendResetLink($credentials, function (CanResetPassword $user, string $token) use ($panel): void {
            if (! method_exists($user, 'notify')) {
                throw new LogicException('Panel password recovery requires a notifiable user.');
            }
            $user->notify(new ResetPasswordNotification(
                $this->urls->reset($panel, $token, $user->getEmailForPasswordReset()),
                (int) (config("auth.passwords.{$panel->passwordBroker()}.expire") ?? 60),
                app()->getLocale(),
            ));
            event(new PasswordResetLinkSent($user));
        });
        if (! in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            throw new LogicException('Unexpected password broker response.');
        }

        return redirect($this->urls->route($panel, 'password.request'))
            ->withInput($request->only('email'))
            ->with('status', __('laraloop::messages.auth_link_sent'));
    }
}
