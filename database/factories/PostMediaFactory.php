<?php

namespace Database\Factories;

use App\Domain\Content\Enums\MediaType;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\PostMedia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostMedia>
 */
class PostMediaFactory extends Factory
{
    protected $model = PostMedia::class;

    public function definition(): array
    {
        $type = fake()->randomElement(MediaType::cases());

        return [
            'post_id' => Post::factory(),
            'file_path' => $type === MediaType::Image
                ? 'posts/' . fake()->uuid() . '.jpg'
                : 'posts/' . fake()->uuid() . '.mp4',
            'type' => $type,
            'display_order' => fake()->numberBetween(0, 9),
            'alt_text' => fake()->optional(0.6)->sentence(),
        ];
    }

    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => 'posts/' . fake()->uuid() . '.jpg',
            'type' => MediaType::Image,
        ]);
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => 'posts/' . fake()->uuid() . '.mp4',
            'type' => MediaType::Video,
        ]);
    }
}
