<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeaseFactory extends Factory
{
    protected $model = Lease::class;

    public function definition(): array
    {
        $startsAt = now()->addDays(7);

        return [
            'application_id' => null,
            'listing_id' => Listing::factory(),
            'tenant_id' => User::factory(),
            'landlord_id' => User::factory(),
            'monthly_rent' => $this->faker->numberBetween(50000, 400000),
            'monthly_charges' => null,
            'deposit_amount' => $this->faker->numberBetween(50000, 400000),
            'starts_at' => $startsAt,
            'duration_months' => 12,
            'ends_at' => $startsAt->copy()->addMonths(12),
            'pdf_path' => 'leases/test.pdf',
            'signed_at' => now(),
            'deposit_status' => 'pending',
            'first_rent_status' => 'pending',
            'status' => 'active',
            'tenant_notice_days' => 30,
            'landlord_notice_days' => 90,
        ];
    }
}
