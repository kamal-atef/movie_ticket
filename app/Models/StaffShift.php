<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class StaffShift extends Model
{
    use SoftDeletes;
    protected $table = 'staff_shifts';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cash_opening' => 'decimal:2', 'cash_closing' => 'decimal:2'];
    }
}
