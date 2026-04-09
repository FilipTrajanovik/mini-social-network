<?php

namespace Database\Factories;

use App\Domain\Content\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $posts = [
            "Just got back from an amazing hike! The views were absolutely worth every step.",
            "Anyone else think coffee is the only reason Monday mornings are survivable?",
            "Working on a new project and honestly loving every minute of it.",
            "Throwback to the best road trip of my life. Miss those days so much.",
            "Hot take: pineapple on pizza is actually good. Fight me.",
            "Finally finished that book I've been meaning to read for months. 10/10 would recommend.",
            "There is nothing better than a lazy Sunday with no plans whatsoever.",
            "Cooked a new recipe tonight and somehow it actually turned out great. Small wins!",
            "The weather today was absolutely perfect. Hope everyone got to enjoy it.",
            "Reminder that it's okay to take a break. Rest is productive too.",
            "Just hit a personal best at the gym today. All those early mornings are paying off.",
            "Can we talk about how good this sunset looks? Nature never misses.",
            "Three years at this job and I still learn something new every single day.",
            "Unpopular opinion: mornings are actually kind of magical if you wake up early enough.",
            "Nothing beats catching up with old friends over good food. Needed that today.",
            "Spent the afternoon reorganising my desk and now I feel like a brand new person.",
            "Just discovered a tiny café around the corner and I think I found my new favourite spot.",
            "The older I get the more I appreciate a quiet evening at home.",
            "Started learning guitar last week. My fingers hurt but I'm obsessed.",
            "Some days you just need to go for a long walk and clear your head.",
        ];

        return [
            'user_id' => User::factory(),
            'body' => fake()->randomElement($posts),
        ];
    }
}
