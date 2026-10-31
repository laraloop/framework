<?php

namespace Laraloop\Tests\Fixtures;

class CustomPasswordUser extends AuthenticationUser
{
    protected $authPasswordName = 'credential';
}
