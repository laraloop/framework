<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RelationFieldPost extends Post
{
    public function getConnectionName(): ?string
    {
        return RelationFieldsProvider::$connection ?? parent::getConnectionName();
    }

    protected $table = 'posts';

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(RelationTag::class, 'relation_post_tag', 'post_id', 'tag_code', 'id', 'code')->withPivot('note')->withTimestamps();
    }

    public function softTags(): BelongsToMany
    {
        return $this->belongsToMany(SoftRelationTag::class, 'relation_post_tag', 'post_id', 'tag_code', 'id', 'code')->withPivot('note')->withTimestamps();
    }

    public function otherTags(): BelongsToMany
    {
        return $this->belongsToMany(RelationTag::class, 'relation_post_other_tag', 'post_id', 'tag_code', 'id', 'code');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(RelationTag::class, 'author_code', 'code')->withDefault(['name' => 'Invented']);
    }
}
