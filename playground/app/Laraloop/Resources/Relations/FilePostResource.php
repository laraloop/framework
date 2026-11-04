<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Relations;

use App\Laraloop\Resources\Posts\PostResource;
use Laraloop\Relations\HasMany;

class FilePostResource extends PostResource
{
    protected static string $key = 'app:resource:file-posts';

    protected static string $slug = 'file-posts';

    public function label(): string
    {
        return 'Posts with files';
    }

    public function relations(): array
    {
        return [HasMany::make('attachments')->label('Files')->resource(FileAttachmentResource::class)
            ->query(fn ($query) => $query->where('media_type', 'upload-demo'))];
    }
}
