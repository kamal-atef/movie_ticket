<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Auditorium extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Auditorium $auditorium): void {
            $force = $auditorium->isForceDeleting();
            $auditorium->showtimes()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $auditorium->seats()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
        });
        static::restoring(function (Auditorium $auditorium): void {
            Seat::withTrashed()->where('auditorium_id', $auditorium->id)->restore();
            Showtime::withTrashed()->where('auditorium_id', $auditorium->id)->get()->each->restore();
        });
    }

    protected $table = 'auditoriums';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
