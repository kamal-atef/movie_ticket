<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            $force = $user->isForceDeleting();
            $user->apiTokens()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->weeklySchedules()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->shifts()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->reviews()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->movieReactions()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->reviewLikes()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->reviewReplies()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->supportTickets()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
            $user->supportReplies()->withTrashed()->get()->each(fn ($row) => $force ? $row->forceDelete() : $row->delete());
        });
        static::restoring(function (User $user): void {
            StaffWeeklySchedule::withTrashed()->where('user_id', $user->id)->restore();
            StaffShift::withTrashed()->where('user_id', $user->id)->restore();
            Review::withTrashed()->where('user_id', $user->id)->restore();
            MovieReaction::withTrashed()->where('user_id', $user->id)->restore();
            ReviewLike::withTrashed()->where('user_id', $user->id)->restore();
            ReviewReply::withTrashed()->where('user_id', $user->id)->restore();
            SupportTicket::withTrashed()->where('customer_id', $user->id)->restore();
            SupportReply::withTrashed()->where('user_id', $user->id)->restore();
        });
    }

    use Notifiable;

    protected $table = 'users';
    public $timestamps = false;
    protected $fillable = ['full_name', 'email', 'password_hash', 'role', 'branch_id', 'phone', 'monthly_salary', 'active'];
    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return ['monthly_salary' => 'decimal:2', 'active' => 'boolean', 'created_at' => 'datetime'];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }
    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }
    public function apiTokens(): HasMany { return $this->hasMany(ApiToken::class); }
    public function weeklySchedules(): HasMany
    {
        return $this->hasMany(StaffWeeklySchedule::class);
    }
    public function weeklySchedule(): HasMany
    {
        return $this->weeklySchedules();
    }
    public function shifts(): HasMany
    {
        return $this->hasMany(StaffShift::class);
    }
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
    public function movieReactions(): HasMany { return $this->hasMany(MovieReaction::class); }
    public function reviewLikes(): HasMany { return $this->hasMany(ReviewLike::class); }
    public function reviewReplies(): HasMany { return $this->hasMany(ReviewReply::class); }
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class, 'customer_id');
    }
    public function supportReplies(): HasMany
    {
        return $this->hasMany(SupportReply::class);
    }
    public function isStaff(): bool
    {
        return in_array($this->role, ['cashier', 'usher', 'manager', 'customer_service'], true);
    }
}
