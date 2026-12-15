<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Showtime extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Showtime $showtime): void {
            $force = $showtime->isForceDeleting();
            $showtime->bookings()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            SeatHold::where('showtime_id', $showtime->id)->delete();
        });
        static::restoring(function (Showtime $showtime): void {
            Booking::withTrashed()->where('showtime_id', $showtime->id)->get()->each->restore();
        });
    }

    protected $table = 'showtimes';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'ticket_price' => 'decimal:2'];
    }
    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }
    public function auditorium(): BelongsTo
    {
        return $this->belongsTo(Auditorium::class);
    }
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
