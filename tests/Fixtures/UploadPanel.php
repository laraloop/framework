<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Panels\Panel;

class UploadPanel extends Panel
{
    protected static string $key = 'tests:uploads';

    protected static string $path = 'uploads';

    public function label(): string
    {
        return 'Uploads';
    }

    public function resources(): array
    {
        return [UploadResource::make()->query(fn ($q, $r) => $q->where('user_id', $r->user()->id))->indexQuery(fn ($q) => $q->where('status', 'published')),
            UploadParentResource::make()->query(fn ($q, $r) => $q->where('user_id', $r->user()->id))];
    }
}
