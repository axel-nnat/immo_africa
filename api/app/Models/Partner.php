<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'name', 'contact_phone', 'contact_email', 'coverage_cities', 'status', 'notes',
    ];

    protected $casts = [
        'coverage_cities' => 'array',
    ];
}
