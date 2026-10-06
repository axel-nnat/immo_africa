<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 *
 * Factory de base des réservations courte durée.
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'seeker_id' => User::factory(),
            'status' => Booking::STATUS_REQUESTED,
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(5),
            'guests_count' => fake()->numberBetween(1, 4),
            'qr_code_token' => fake()->unique()->uuid(),
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn () => ['status' => Booking::STATUS_ACCEPTED]);
    }

    public function confirmed(): static
    {
        return $this->accepted();
    }
}
