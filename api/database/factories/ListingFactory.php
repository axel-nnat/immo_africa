<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Enums\PricePeriod;
use App\Enums\PropertyType;
use App\Enums\UsageClass;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    protected $model = Listing::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),

            'usage_class' => 'residential',
            'property_type' => 'apartment',
            'price_period' => 'month',
            'status' => 'published',

            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'price' => $this->faker->numberBetween(20000, 500000),
            'charges' => $this->faker->numberBetween(0, 20000),
            'deposit_amount' => $this->faker->numberBetween(0, 500000),
            'surface_m2' => $this->faker->randomFloat(2, 15, 300),

            'city' => $this->faker->randomElement(['Douala', 'Yaoundé', 'Bafoussam', 'Garoua']),
            'neighborhood' => $this->faker->streetName(),
            'landmark' => $this->faker->optional()->sentence(3),

            'lat' => $this->faker->latitude(2, 13),
            'lng' => $this->faker->longitude(8, 16),

            'amenities' => $this->faker->randomElements(['eau 24h/24', 'électricité', 'parking', 'sécurité'], 2),
            'photo_urls' => [$this->faker->imageUrl(), $this->faker->imageUrl()],
        ];
    }

    /**
     * Nouveau (Lot 2A) — bien business cohérent (docs/decisions/0014).
     */
    public function business(): static
    {
        return $this->state(fn (array $attributes) => [
            'usage_class' => UsageClass::Business->value,
            'property_type' => $this->faker->randomElement(PropertyType::valuesFor(UsageClass::Business)),
        ]);
    }

    /**
     * Nouveau (Lot 2A) — bien évènementiel cohérent (docs/decisions/0014).
     */
    // ListingFactory.php
    public function withoutPhotos(): static
    {
        return $this->state(fn () => ['photo_urls' => []]);
    }

    public function event(): static
    {
        return $this->state(fn (array $attributes) => [
            'usage_class' => UsageClass::Event->value,
            'property_type' => $this->faker->randomElement(PropertyType::valuesFor(UsageClass::Event)),
            'price_period' => PricePeriod::Day->value,
        ]);
    }

    /**
     * Nouveau (Lot 2A) — pour les tests du cycle de vie draft -> submit.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ListingStatus::Draft->value,
        ]);
    }
}
