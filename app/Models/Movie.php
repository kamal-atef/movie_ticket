<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
class Movie extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Movie $movie): void {
            $force = $movie->isForceDeleting();
            $movie->showtimes()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $movie->reactions()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
        });
        static::restoring(function (Movie $movie): void {
            Showtime::withTrashed()->where('movie_id', $movie->id)->get()->each->restore();
            MovieReaction::withTrashed()->where('movie_id', $movie->id)->restore();
        });
    }

    protected $table = 'movies';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['active' => 'boolean', 'release_date' => 'date'];
    }
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable')->latest();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MovieReaction::class);
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
