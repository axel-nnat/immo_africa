<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => null,
            // Format camerounais (+237 puis 9 chiffres) — voir
            // app/Http/Requests/Auth/RequestOtpRequest.
            'phone' => '+237'.fake()->unique()->numerify('6########'),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => null,
        ];
    }

    public function withRole(string $role): static
    {
        return $this->state(fn (array $attributes) => ['role' => $role]);
    }

    public function phoneVerified(): static
    {
        return $this->state(fn (array $attributes) => ['phone_verified_at' => now()]);
    }

    public function cniVerified(): static
    {
        return $this->state(fn (array $attributes) => [
            'cni_verified_at' => now(),
            'cni_review_status' => 'verified',
        ]);
    }
}
