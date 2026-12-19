<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
class Branch extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Branch $branch): void {
            $force = $branch->isForceDeleting();
            $branch->hours()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $branch->auditoriums()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $branch->staff()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
        });
        static::restoring(function (Branch $branch): void {
            BranchHour::withTrashed()->where('branch_id', $branch->id)->restore();
            Auditorium::withTrashed()->where('branch_id', $branch->id)->get()->each->restore();
            User::withTrashed()->where('branch_id', $branch->id)->get()->each->restore();
        });
    }

    protected $table = 'branches';
    public $timestamps = false;
    protected $guarded = [];
    protected function casts(): array
    {
        return ['active' => 'boolean', 'ticket_price' => 'decimal:2'];
    }
    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable')->latest();
    }

    public function hours(): HasMany
    {
        return $this->hasMany(BranchHour::class);
    }
    public function auditoriums(): HasMany
    {
        return $this->hasMany(Auditorium::class);
    }
    public function staff(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
