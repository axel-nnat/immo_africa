<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class FaqBotUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $bot = User::firstOrCreate(
            ['phone' => '+237600000000'],
            [
                'name' => 'Assistant ImmoAfrica',
                'phone_verified_at' => now(),
                'role' => 'demandeur',
            ]
        );

        $this->command->info("FAQ_BOT_USER_ID = {$bot->id}");
    }
}
