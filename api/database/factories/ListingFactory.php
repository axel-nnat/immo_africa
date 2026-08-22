<?php

namespace Database\Factories;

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
}
