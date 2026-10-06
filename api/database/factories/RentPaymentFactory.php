<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\RentPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

class RentPaymentFactory extends Factory
{
    protected $model = RentPayment::class;

    public function definition(): array
    {
        return [
            'lease_id' => Lease::factory(),
            'month_number' => 1,
            'due_date' => now()->addMonth(),
            'rent_amount' => $this->faker->numberBetween(50000, 400000),
            'charges_amount' => null,
            'status' => 'due',
            'paid_at' => null,
            'quittance_pdf_path' => null,
            'reminder_sent_at' => null,
            'late_alert_sent_at' => null,
        ];
    }
}
