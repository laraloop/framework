<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class LookupComment extends Comment
{
    protected $table = 'lookup_comments';

    public function post(): BelongsTo
    {
        return parent::post()->withoutGlobalScope('hidden')->with('comments')->withCount('comments')
            ->where(fn ($q) => $q->where('status', '!=', 'blocked')->orWhere('status', 'published'));
    }

    public function parentAlias(): BelongsTo
    {
        return $this->post();
    }

    public function numbered(): BelongsTo
    {
        return $this->belongsTo(RelationPost::class, 'parent_title', 'id');
    }

    public function wrongType(): HasMany
    {
        return $this->hasMany(RelationPost::class, 'user_id');
    }

    public function polymorphic(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        static::creating(function (self $record) {
            $record->slug ??= (string) Str::uuid();
            $record->tenant ??= auth()->id();
        });
    }
}
