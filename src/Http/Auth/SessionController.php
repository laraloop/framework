<?php

declare(strict_types=1);

namespace Laraloop\Http\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laraloop\Auth\AuthUrls;
use Laraloop\Panels\PanelRegistry;

final class SessionController
{
    public function __construct(private readonly PanelRegistry $panels, private readonly AuthUrls $urls, private readonly AuthPageData $pages) {}

    public function create(Request $request): Response
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));

        return Inertia::render('Auth/Login', $this->pages->forPanel($panel, $request, 'login.store'));
    }

    public function store(Request $request): RedirectResponse
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::guard($panel->guard())->attempt($credentials)) {
            throw ValidationException::withMessages(['auth' => __('laraloop::messages.auth_credentials')]);
        }
        $request->session()->regenerate();
        $intended = $request->session()->get('url.intended');
        if (! is_string($intended) || ! $this->urls->isLocal($intended)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended($panel->homeUrl());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $panel = $this->panels->get((string) $request->route('_laraloop_panel'));
        if (Auth::guard($panel->guard())->check()) {
            Auth::guard($panel->guard())->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect($this->urls->requiredLogin($panel, $request));
    }
}
