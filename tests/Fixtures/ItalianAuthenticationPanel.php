<?php

namespace Laraloop\Tests\Fixtures;

class ItalianAuthenticationPanel extends AuthenticationPanel
{
    protected static string $key = 'tests:auth-it';

    protected static string $path = 'auth-it';

    public function locale(): string
    {
        return 'it';
    }

    public function homeUrl(): string
    {
        return url('/auth-it/posts');
    }
}
