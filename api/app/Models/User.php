<?php

namespace App\Models;

use App\Enums\CniReviewStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Quatre niveaux de vérification (Tome II 1.4) exposés comme attributs
 * calculés. Portée de l'Étape 1 : les 4 badges sont tous implémentés (les
 * colonnes *_verified_at existent déjà depuis l'Étape 0), mais seuls les
 * mécanismes de SAISIE des niveaux 1 (téléphone) et 2 (CNI) sont construits
 * à cette étape — le selfie (niveau 3) et le titre foncier MINDCAF
 * (niveau 4) n'ont pas encore de point d'entrée (Tome II 3.2 rattache le
 * titre foncier à la mise en ligne d'une annonce, donc à l'Étape 2). Voir
 * docs/decisions/0009.
 *
 * @property-read bool $phone_verified
 * @property-read bool $identity_verified
 * @property-read bool $selfie_verified
 * @property-read bool $land_title_verified
 * @property-read int $verification_level
 * @property-read array<int, string> $badges
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'password', 'role', 'whatsapp_number', 'city',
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
        'cni_submitted_at' => 'datetime',
        'cni_number' => 'encrypted', // chiffrement au repos (Tome III 6.1) — fait à l'Étape 0
        'cni_review_status' => CniReviewStatus::class,
        'password' => 'hashed',
    ];

    // Le calcul réel du score de fiabilité (Tome II 1.5) est un service isolé
    // et testé : App\Services\Reliability\ReliabilityScoreService.
    // `reliability_score` ci-dessus n'est qu'un cache, rafraîchi par ce
    // service (méthode refreshAndPersist()).

    /**
     * Nom montré aux autres utilisateurs : prénom et initiale (« Mireille N. »).
     */
    public function publicName(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return 'Utilisateur ImmoAfrica';
        }

        return count($parts) === 1
            ? $parts[0]
            : $parts[0].' '.mb_strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)).'.';
    }

    protected function phoneVerified(): Attribute
    {
        return Attribute::make(get: fn () => $this->phone_verified_at !== null);
    }

    protected function identityVerified(): Attribute
    {
        return Attribute::make(get: fn () => $this->cni_verified_at !== null);
    }

    protected function selfieVerified(): Attribute
    {
        return Attribute::make(get: fn () => $this->selfie_verified_at !== null);
    }

    protected function landTitleVerified(): Attribute
    {
        return Attribute::make(get: fn () => $this->land_title_verified_at !== null);
    }

    /**
     * Niveau 0 à 4 (Tome II 1.4). Suppose une progression normale
     * (téléphone → identité → selfie → titre), cohérente avec l'ordre du
     * parcours d'inscription (1.3). `badges` ci-dessous reste la source
     * exacte si un niveau était atteint hors ordre (ex. relecture manuelle
     * admin sans passage par les niveaux précédents).
     */
    protected function verificationLevel(): Attribute
    {
        return Attribute::make(get: function () {
            $level = 0;

            if ($this->phone_verified) {
                $level = 1;
            }

            if ($this->identity_verified) {
                $level = 2;
            }

            if ($this->selfie_verified) {
                $level = 3;
            }

            if ($this->role === 'owner' && $this->land_title_verified) {
                $level = 4;
            }

            return $level;
        });
    }

    protected function badges(): Attribute
    {
        return Attribute::make(get: function () {
            $badges = [];

            if ($this->phone_verified) {
                $badges[] = 'Téléphone confirmé';
            }

            if ($this->identity_verified) {
                $badges[] = 'Identité confirmée';
            }

            if ($this->selfie_verified) {
                $badges[] = 'Selfie validé';
            }

            if ($this->role === 'owner' && $this->land_title_verified) {
                $badges[] = 'Titre vérifié MINDCAF';
            }

            return $badges;
        });
    }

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

    /**
     * Avis reçus par l'utilisateur (Tome II 1.5, critère "avis positifs").
     * Schéma confirmé : reviews.reviewee_id (celui qui est noté).
     */
    public function reviewsReceived()
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }
}
