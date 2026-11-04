<?php

namespace Laraloop\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RelationTag extends Model
{
    public function getConnectionName(): ?string
    {
        return RelationFieldsProvider::$connection ?? parent::getConnectionName();
    }

    protected $table = 'relation_tags';

    protected $guarded = [];

    public $timestamps = false;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function authoredPosts(): HasMany
    {
        return $this->hasMany(RelationFieldPost::class, 'author_code', 'code');
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(RelationFieldPost::class, 'relation_post_tag', 'tag_code', 'post_id', 'code', 'id');
    }
}
