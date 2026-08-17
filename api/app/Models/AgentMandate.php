<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AgentMandate extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id', 'owner_id', 'listing_id', 'mandate_type', 'commission_rate',
        'status', 'pdf_path', 'signed_at', 'starts_at', 'ends_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
        'starts_at' => 'date',
        'ends_at' => 'date',
    ];

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class);
    }
}
