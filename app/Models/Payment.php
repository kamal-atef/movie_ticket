<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Payment extends Model
{
    use SoftDeletes;
    protected $table = 'payments';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'payload' => 'array', 'created_at' => 'datetime', 'updated_at' => 'datetime'];
    }
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
