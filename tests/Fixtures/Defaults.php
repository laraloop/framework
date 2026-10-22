<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Resources\ResourceConfiguration;

class Defaults extends ResourceConfiguration
{
    protected function setUp(): void
    {
        $this->query(fn ($query) => $query->where('status', 'published'));
    }
}
