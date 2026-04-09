<?php

namespace Database\Factories;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    protected $model = Comment::class;

    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'user_id' => User::factory(),
            'parent_comment_id' => null,
            'body' => fake()->randomElement([
                'This is so true!',
                'Love this!',
                'Couldn\'t agree more.',
                'Where was this taken?',
                'This made my day, thank you!',
                'Absolutely stunning!',
                'Same here, honestly.',
                'I needed to hear this today.',
                'Goals right there!',
                'You always know what to say.',
                'This is everything.',
                'Tell me more!',
                'Saving this for later.',
                'So relatable!',
                'Okay but this is literally me every time.',
            ]),
        ];
    }

    public function reply(Comment $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'post_id' => $parent->post_id,
            'parent_comment_id' => $parent->id,
        ]);
    }
}
