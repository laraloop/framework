<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class EnforceCsrf extends PreventRequestForgery
{
    protected function runningUnitTests()
    {
        return false;
    }
}
