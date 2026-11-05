<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\HasOne;

class HasOneParent extends RelatedParent
{
    public function profile(): HasOne
    {
        return $this->hasOne(LookupComment::class, 'parent_title', 'title')->with('post')->withCount('post')->withDefault(['body' => 'Not persisted']);
    }

    public function latestProfile(): HasOne
    {
        return $this->profile()->latestOfMany();
    }

    public function softProfile(): HasOne
    {
        return $this->hasOne(SoftRelatedComment::class, 'parent_title', 'title');
    }
}
