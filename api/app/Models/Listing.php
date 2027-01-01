<?php

namespace App\Models;

use App\Enums\ListingStatus;
use App\Enums\PricePeriod;
use App\Enums\PropertyType;
use App\Enums\UsageClass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

/**
 * @property int $owner_id
 * @property int $price
 * @property array<int, array<string, mixed>>|null $panoramas
 * @property-read User $owner
 * @property Carbon|null $moderation_submitted_at
 * @property Carbon|null $moderation_decided_at
 * @property string|null $moderation_reason_code
 * @property string|null $moderation_message
 * @property Carbon|null $sla_warning_sent_at
 * @property Carbon|null $sla_breach_sent_at
 * @property string|null $video_processing_status
 */
class Listing extends Model
{
    use HasFactory, Searchable, SoftDeletes;

    protected $fillable = [
        'owner_id', 'usage_class', 'property_type', 'price_period', 'title', 'description',
        'price', 'charges', 'deposit_amount', 'surface_m2', 'city', 'neighborhood', 'landmark',
        'lat', 'lng', 'amenities', 'photo_urls', 'video_url', 'status',
        'risk_score', 'boosted_until', // Lot 2D
        'moderation_submitted_at', 'moderation_decided_at',
        'moderation_reason_code', 'moderation_message', 'video_processing_status',
        'sla_warning_sent_at', 'sla_breach_sent_at',
        'details', 'available_from', 'owner_contact_id',
    ];

    protected $casts = [
        'usage_class' => UsageClass::class,
        'price_period' => PricePeriod::class,
        'status' => ListingStatus::class,

        'amenities' => 'array',
        'photo_urls' => 'array',
        'panoramas' => 'array',
        'details' => 'array',
        'available_from' => 'date',
        'price_lowered_at' => 'datetime',
        'rented_at' => 'datetime',
        'previous_price' => 'integer',

        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'surface_m2' => 'decimal:2',
        'indice_immoafrica' => 'decimal:2',
        'risk_score' => 'integer', // Lot 2D

        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'boosted_until' => 'datetime',
        'moderation_submitted_at' => 'datetime',
        'moderation_decided_at' => 'datetime',
        'sla_warning_sent_at' => 'datetime',
        'sla_breach_sent_at' => 'datetime',
    ];

    // La dépendance usage_class -> property_type est tranchée :
    // App\Enums\PropertyType::allowedFor() + docs/decisions/0014.

    protected static function booted(): void
    {
        // Baisse de prix d'une annonce en ligne : le site affiche « Prix en baisse » pendant 14 jours.
        static::saving(function (Listing $listing): void {
            if (! $listing->exists || ! $listing->isDirty('price')) {
                return;
            }
            $before = $listing->getOriginal('price');
            $after = $listing->price;
            if (is_numeric($before) && is_numeric($after) && (int) $after < (int) $before && $listing->published_at !== null) {
                $listing->previous_price = (int) $before;
                $listing->price_lowered_at = now();
            } elseif (is_numeric($before) && is_numeric($after) && (int) $after > (int) $before) {
                $listing->previous_price = null;
                $listing->price_lowered_at = null;
            }
        });
    }

    /**
     * Fiche du propriétaire qui a confié le bien à l'équipe (usage interne).
     *
     * @return BelongsTo<OwnerContact, $this>
     */
    public function ownerContact(): BelongsTo
    {
        return $this->belongsTo(OwnerContact::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function evaluations()
    {
        return $this->hasMany(ListingEvaluation::class);
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function boostOrders()
    {
        return $this->hasMany(BoostOrder::class);
    }

    public function agentMandates()
    {
        return $this->hasMany(AgentMandate::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ListingStatus::Published);
    }

    /*
    |--------------------------------------------------------------------------
    | Recherche (Étape 3, Lot 3A — Tome III 1.3)
    |--------------------------------------------------------------------------
    */

    /**
     * Nom de l'index Meilisearch. Le préfixe éventuel de SCOUT_PREFIX
     * s'applique automatiquement par-dessus ce nom — pas besoin de le
     * répéter ici.
     */
    public function searchableAs(): string
    {
        return config('scout.prefix').'listings';
    }

    /**
     * Seule une annonce publiée entre dans l'index public. Défense en
     * profondeur : ListingSearchService filtre aussi explicitement sur
     * status="published" à chaque requête (docs/decisions/0021) — ne
     * jamais compter sur ce seul verrou si l'un des deux mécanismes est
     * un jour modifié sans l'autre.
     */
    public function shouldBeSearchable(): bool
    {
        return $this->status === ListingStatus::Published;
    }

    /**
     * Champs exposés à Meilisearch. Volontairement plus large que
     * ListingSearchResource (qui allège la réponse HTTP) : l'index sert
     * à la fois la recherche plein texte (title/description/...), les
     * filtres structurés (usage_class, price, amenities...) et le tri
     * (published_at_ts, _geo).
     *
     * risk_score n'y figure jamais : signal de modération interne
     * (Lot 2D), jamais destiné au public.
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'usage_class' => $this->usage_class?->value,
            'property_type' => $this->property_type,
            // Libellé en français, pour qu'on trouve « appartement » ou « boutique » en texte libre.
            'property_label' => PropertyType::tryFrom((string) $this->property_type)?->label(),
            'price_period' => $this->price_period?->value,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price === null ? null : (float) $this->price,
            'charges' => $this->charges === null ? null : (float) $this->charges,
            'surface_m2' => $this->surface_m2 === null ? null : (float) $this->surface_m2,
            'city' => $this->city,
            'neighborhood' => $this->neighborhood,
            'landmark' => $this->landmark,
            'amenities' => $this->amenities ?? [],
            'photo_urls' => $this->photo_urls ?? [],
            'indice_immoafrica' => $this->indice_immoafrica === null ? null : (float) $this->indice_immoafrica,
            'is_boosted' => $this->boosted_until !== null && $this->boosted_until->isFuture(),
            'status' => $this->status?->value,
            'published_at_ts' => $this->published_at?->timestamp,
            // Détails et repères affichés sur les cartes de résultats et utilisés par les filtres.
            'bedrooms' => $this->details['bedrooms'] ?? null,
            'furnished' => (bool) ($this->details['furnished'] ?? false),
            'has_tour' => count($this->panoramas ?? []) > 0,
            'price_lowered_at_ts' => $this->price_lowered_at?->timestamp,
            '_geo' => ($this->lat !== null && $this->lng !== null)
                ? ['lat' => (float) $this->lat, 'lng' => (float) $this->lng]
                : null,
        ];
    }
}
