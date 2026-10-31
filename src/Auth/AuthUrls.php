<?php

declare(strict_types=1);

namespace Laraloop\Auth;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laraloop\Panels\Panel;
use LogicException;

/** @internal Destinations resolved for the current request, never at Panel registration. */
final class AuthUrls
{
    public function route(Panel $panel, string $operation): string
    {
        return route("laraloop.{$panel->key()}.auth.{$operation}");
    }

    public function login(Panel $panel, Request $request): ?string
    {
        return $panel->hasLogin()
            ? $this->route($panel, 'login')
            : ($panel->loginUrl() ?? (new AuthenticationException)->redirectTo($request));
    }

    public function requiredLogin(Panel $panel, Request $request): string
    {
        return $this->login($panel, $request) ?? throw new LogicException('Panel password recovery requires a login destination.');
    }

    public function logout(Panel $panel): ?string
    {
        return $panel->hasLogin() ? $this->route($panel, 'logout') : $panel->logoutUrl();
    }

    public function reset(Panel $panel, string $token, string $email): string
    {
        $path = route("laraloop.{$panel->key()}.auth.password.reset", ['token' => $token, 'email' => $email], false);

        return rtrim((string) config('app.url'), '/').$path;
    }

    public function isLocal(string $url): bool
    {
        if (str_contains($url, '\\') || preg_match('/[\x00-\x20]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return true;
        }
        $target = parse_url($url);
        $origin = parse_url((string) config('app.url'));

        return is_array($target) && is_array($origin)
            && isset($target['scheme'], $target['host'], $origin['scheme'], $origin['host'])
            && ! isset($target['user']) && ! isset($target['pass'])
            && strtolower($target['scheme']) === strtolower($origin['scheme'])
            && strtolower($target['host']) === strtolower($origin['host'])
            && ($target['port'] ?? null) === ($origin['port'] ?? null);
    }
}
