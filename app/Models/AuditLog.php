<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class AuditLog extends Model
{
    use SoftDeletes;
    protected $table = 'audit_logs';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }
}
