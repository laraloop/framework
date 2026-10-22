<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = ['title', 'status', 'published_on', 'is_featured'];

    protected $attributes = ['status' => 'draft', 'is_featured' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_on' => 'date', 'is_featured' => 'boolean'];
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
