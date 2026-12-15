<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BookingSeat extends Model
{
    use SoftDeletes;
    protected $table = 'booking_seats';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2'];
    }
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }
}
