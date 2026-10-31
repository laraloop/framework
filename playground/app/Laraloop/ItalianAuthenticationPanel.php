<?php

declare(strict_types=1);

namespace App\Laraloop;

class ItalianAuthenticationPanel extends AuthenticationPanel
{
    protected static string $key = 'app:panel:auth-it';

    protected static string $path = 'auth-it';

    public function locale(): string
    {
        return 'it';
    }
}
