<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BranchHour extends Model
{
    use SoftDeletes;
    protected $table = 'branch_hours';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['is_closed' => 'boolean'];
    }
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
