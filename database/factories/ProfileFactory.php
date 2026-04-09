<?php

namespace Database\Factories;

use App\Domain\IdentityAndAccess\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    protected $model = Profile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bio' => fake()->optional(0.8)->sentences(2, true),
            'avatar_path' => fake()->optional(0.7)->imageUrl(200, 200, 'people'),
            'cover_path' => fake()->optional(0.5)->imageUrl(1200, 400, 'nature'),
        ];
    }
}
