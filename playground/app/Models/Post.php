<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = ['title', 'status', 'published_on', 'is_featured', 'description', 'quantity', 'rating', 'channels', 'keywords', 'audiences', 'published_at', 'opens_at'];

    protected $attributes = ['status' => 'draft', 'is_featured' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_on' => 'date', 'published_at' => 'immutable_datetime', 'is_featured' => 'boolean', 'quantity' => 'integer', 'rating' => 'float', 'word_count' => 'integer', 'keywords' => 'array', 'channels' => 'array', 'audiences' => 'array'];
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'post_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'post_id');
    }

    /** @return HasMany<Comment, $this> */
    public function unreviewedComments(): HasMany
    {
        return $this->comments()->where('approved', false);
    }

    /** @return HasMany<Attachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'post_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    protected static function booted(): void
    {
        static::creating(function (Post $post): void {
            if ($post->getAttribute('user_id') === null) {
                $post->setAttribute('user_id', auth()->id());
            }
        });
    }
}
