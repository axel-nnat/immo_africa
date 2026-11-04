<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'participant_one_id' => User::factory(),
            'participant_two_id' => User::factory(),
            'phone_numbers_revealed_at' => null,
            'last_message_at' => null,
            'archived_at' => null,
            'purge_requested_at' => null,
            'purged_at' => null,
        ];
    }

    public function phoneNumbersRevealed(): static
    {
        return $this->state(fn () => ['phone_numbers_revealed_at' => now()]);
    }
}
