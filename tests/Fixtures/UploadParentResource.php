<?php

namespace Laraloop\Tests\Fixtures;

use Laraloop\Relations\HasMany;

class UploadParentResource extends PostResource
{
    protected static string $key = 'tests:upload-parent';

    protected static string $slug = 'parents';

    protected static string $model = UploadParent::class;

    public function relations(): array
    {
        return [HasMany::make('uploads')->resource(UploadResource::class)->query(fn ($query) => $query->where('title', '!=', 'hidden-related'))];
    }
}
