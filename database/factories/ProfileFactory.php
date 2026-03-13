<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'         => User::factory(),
            'username'        => $this->faker->unique()->userName(),
            'name'            => $this->faker->name(),
            'bio'             => $this->faker->sentence(),
            'email'           => $this->faker->safeEmail(),
            'likes_count'     => $this->faker->numberBetween(0, 500_000),
            'last_scraped_at' => now(),
        ];
    }
}
