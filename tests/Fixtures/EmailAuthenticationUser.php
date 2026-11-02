<?php

namespace Laraloop\Tests\Fixtures;

class EmailAuthenticationUser extends AuthenticationUser
{
    public function getAuthIdentifierName()
    {
        return 'email';
    }
}
