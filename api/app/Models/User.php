<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role',
    ];

    protected $hidden = [
        'password', 'remember_token', 'cni_number',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'cni_verified_at' => 'datetime',
        'selfie_verified_at' => 'datetime',
        'land_title_verified_at' => 'datetime',
        'agent_certified_at' => 'datetime',
        'last_dispute_at' => 'datetime',
        'profile_completed_at' => 'datetime',
        'cni_document_paths' => 'array',
        'cni_number' => 'encrypted', // chiffrement au repos (Tome III 6.1)
        'password' => 'hashed',
    ];

    // Le calcul réel du score de fiabilité (Tome II 1.5) est un service isolé
    // et testé à l'Étape 1 — `reliability_score` ci-dessus n'est qu'un cache.
    // Les 4 badges de vérification (1.4) deviendront des accesseurs calculés
    // ici à l'Étape 1 (ex. getPhoneVerifiedAttribute()).

    public function listings()
    {
        return $this->hasMany(Listing::class, 'owner_id');
    }

    public function agentMandatesAsAgent()
    {
        return $this->hasMany(AgentMandate::class, 'agent_id');
    }

    public function agentMandatesAsOwner()
    {
        return $this->hasMany(AgentMandate::class, 'owner_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'seeker_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'seeker_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'payer_id');
    }

    public function savedSearches()
    {
        return $this->hasMany(SavedSearch::class);
    }
}
