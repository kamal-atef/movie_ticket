<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovieReaction extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function movie(): BelongsTo { return $this->belongsTo(Movie::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
