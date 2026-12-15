<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class StaffWeeklySchedule extends Model
{
    use SoftDeletes;
    protected $table = 'staff_weekly_schedules';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['updated_at' => 'datetime'];
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
