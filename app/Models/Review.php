<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    use SoftDeletes;

    protected $table = 'reviews';
    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleting(function (Review $review): void {
            $force = $review->isForceDeleting();
            $review->likes()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $review->replies()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
        });
        static::restoring(function (Review $review): void {
            $review->likes()->withTrashed()->restore();
            $review->replies()->withTrashed()->restore();
        });
    }

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    public function likes(): HasMany { return $this->hasMany(ReviewLike::class); }
    public function replies(): HasMany { return $this->hasMany(ReviewReply::class)->latest(); }
}
