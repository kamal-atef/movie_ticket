<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Booking extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Booking $booking): void {
            $force = $booking->isForceDeleting();
            $booking->seats()->withTrashed()->get()->each(fn($row) => $force ? $row->forceDelete() : $row->delete());
            $booking->payments()->withTrashed()->get()->each(fn($row) => $force ? $row->forceDelete() : $row->delete());
            // Holds are temporary locks and should be released, not sent to trash.
            SeatHold::where('booking_id', $booking->id)->delete();
        });
        static::restoring(function (Booking $booking): void {
            BookingSeat::withTrashed()->where('booking_id', $booking->id)->restore();
            Payment::withTrashed()->where('booking_id', $booking->id)->restore();
        });
    }

    protected $table = 'bookings';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'hold_expires_at' => 'datetime', 'paid_at' => 'datetime', 'created_at' => 'datetime'];
    }
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }
    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
    public function cancellationRequests(): HasMany
    {
        return $this->hasMany(BookingCancellationRequest::class);
    }
}
