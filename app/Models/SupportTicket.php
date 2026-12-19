<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use SoftDeletes;

    protected $table = 'support_tickets';
    protected $guarded = [];

    protected static function booted(): void
    {
        static::deleting(function (SupportTicket $ticket): void {
            $force = $ticket->isForceDeleting();
            $ticket->replies()->withTrashed()->get()->each(fn ($reply) => $force ? $reply->forceDelete() : $reply->delete());
        });
        static::restoring(function (SupportTicket $ticket): void {
            SupportReply::withTrashed()->where('ticket_id', $ticket->id)->restore();
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportReply::class, 'ticket_id')->orderBy('created_at');
    }
}
