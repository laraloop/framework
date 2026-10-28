<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\HasMany;

class RelatedParent extends RelationPost
{
    public function comments(): HasMany
    {
        return $this->hasMany(LookupComment::class, 'parent_title', 'title')->withoutGlobalScope('hidden')->with('post')->withCount('post');
    }

    public function softComments(): HasMany
    {
        return $this->hasMany(SoftRelatedComment::class, 'parent_title', 'title')->withoutGlobalScope('hidden')->with('post')->withCount('post');
    }

    public function otherComments(): HasMany
    {
        return $this->comments();
    }
}
