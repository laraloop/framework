<?php

declare(strict_types=1);

namespace Laraloop\Http\Auth;

use Illuminate\Http\Request;
use Laraloop\Auth\AuthUrls;
use Laraloop\Localization\UiCatalog;
use Laraloop\Panels\Panel;

/** @internal Guest presentation has no dependency on Resource data or authorization. */
final class AuthPageData
{
    public function __construct(private readonly AuthUrls $urls, private readonly UiCatalog $catalog) {}

    /** @return array<string, mixed> */
    public function forPanel(Panel $panel, Request $request, string $submit): array
    {
        $email = $request->old('email', $request->query('email', ''));

        return [
            'panel' => ['key' => $panel->key(), 'label' => $panel->label(), 'theme' => $panel->theme()],
            'localization' => $this->catalog->data(),
            'submitUrl' => $this->urls->route($panel, $submit),
            'links' => [
                'login' => $this->urls->requiredLogin($panel, $request),
                'forgotPassword' => $panel->hasPasswordReset() ? $this->urls->route($panel, 'password.request') : null,
            ],
            'email' => is_string($email) ? $email : '',
            'status' => $request->session()->get('status'),
        ];
    }
}
