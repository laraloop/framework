<?php

declare(strict_types=1);

namespace App\Laraloop\Search;

use App\Laraloop\CommentResource;
use App\Models\Comment;
use Laraloop\Search\GlobalSearch;

class SearchCommentResource extends CommentResource
{
    public function globalSearch(): ?GlobalSearch
    {
        return GlobalSearch::make()->searchable(['body', 'slug'])->limit(3)->descriptionUsing(fn (Comment $record): string => $record->slug);
    }
}
