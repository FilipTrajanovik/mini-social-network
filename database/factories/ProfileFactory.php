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
            'bio' => fake()->optional(0.8)->randomElement([
                'Coffee lover. Amateur photographer. Always chasing sunsets.',
                'Software engineer by day, home cook by night.',
                'Traveller at heart. Currently exploring one city at a time.',
                'Dog mum. Book hoarder. Lover of long hikes and strong tea.',
                'Just a person trying to make great things and eat good food.',
                'Fitness enthusiast. Early riser. Probably thinking about tacos right now.',
                'Creative director. Design nerd. Obsessed with good typography.',
                'Outdoor adventurer. Weekend camper. Coffee before anything else.',
                'Music producer by passion, accountant by trade. Life is interesting.',
                'Plant parent. Yoga practitioner. Firm believer in afternoon naps.',
            ]),
            'avatar_path' => fake()->optional(0.7)->imageUrl(200, 200, 'people'),
            'cover_path' => fake()->optional(0.5)->imageUrl(1200, 400, 'nature'),
        ];
    }
}
