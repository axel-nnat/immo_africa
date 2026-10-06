<?php

namespace Database\Factories;

use App\Models\Lease;
use App\Models\LeaseTermination;
use Illuminate\Database\Eloquent\Factories\Factory;

class LeaseTerminationFactory extends Factory
{
    protected $model = LeaseTermination::class;

    public function definition(): array
    {
        $noticeGivenAt = now();

        return [
            'lease_id' => Lease::factory(),
            'initiated_by' => 'tenant',
            'notice_given_at' => $noticeGivenAt,
            'effective_date' => $noticeGivenAt->copy()->addDays(30),
            'move_out_photos' => null,
            'move_out_inspected_at' => null,
            'deposit_deduction_amount' => 0,
            'deduction_reason' => null,
            'deposit_return_status' => 'pending',
            'deposit_returned_at' => null,
        ];
    }
}
