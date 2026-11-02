<?php

declare(strict_types=1);

namespace App\Laraloop\Resources\Search;

use App\Laraloop\Resources\Posts\PostResource;
use App\Models\Post;
use Laraloop\Search\GlobalSearch;

class SearchPostResource extends PostResource
{
    protected static string $key = 'app:resource:search-posts';

    protected static ?string $titleAttribute = 'title';

    public function label(): string
    {
        return 'Published posts';
    }

    public function globalSearch(): ?GlobalSearch
    {
        return GlobalSearch::make()->searchable(['title', 'description'])->descriptionUsing(fn (Post $record): ?string => $record->description);
    }
}
