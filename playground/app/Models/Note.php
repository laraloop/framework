<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use SoftDeletes;

    protected $fillable = ['title'];

    protected static function booted(): void
    {
        static::creating(function (Note $note): void {
            if ($note->getAttribute('user_id') === null) {
                $note->setAttribute('user_id', auth()->id());
            }
        });
    }
}
