<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RelationPost extends RoutePost
{
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_title', 'title')
            ->where(fn ($query) => $query->where('body', '!=', 'never')->orWhere('body', 'common-or'));
    }

    public function unscopedComments(): HasMany
    {
        return $this->comments()->withoutGlobalScope('approved')->with('post')->withCount('post');
    }

    public function otherComments(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_title', 'title')->where('body', 'absent');
    }

    public function wrongType(): HasOne
    {
        return $this->hasOne(Comment::class, 'parent_title', 'title');
    }

    public function wrongModel(): HasMany
    {
        return $this->hasMany(Post::class, 'user_id');
    }
}
