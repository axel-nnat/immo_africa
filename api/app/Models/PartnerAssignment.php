<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PartnerAssignment extends Model
{
    protected $fillable = ['partner_id', 'assignable_type', 'assignable_id', 'assigned_by'];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function assignable(): MorphTo
    {
        return $this->morphTo();
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
