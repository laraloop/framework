<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Contracts\Auth\MustVerifyEmail;

class VerifiedAccountUser extends AuthenticationUser implements MustVerifyEmail {}
