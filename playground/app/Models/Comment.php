<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Comment extends Model
{
    protected $guarded = [];

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    protected static function booted(): void
    {
        static::creating(function (Comment $comment): void {
            if ($comment->getAttribute('user_id') === null) {
                $comment->setAttribute('user_id', auth()->id());
            }
            if ($comment->getAttribute('slug') === null) {
                $comment->setAttribute('slug', (string) Str::uuid());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'can_read' => 'boolean', 'created_at' => 'datetime'];
    }
}
