<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Seat extends Model
{
    use SoftDeletes;
    protected $table = 'seats';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
    public function auditorium(): BelongsTo
    {
        return $this->belongsTo(Auditorium::class);
    }
}
