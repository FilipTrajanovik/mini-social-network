<?php

namespace Database\Factories;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Enums\ReactionType;
use App\Domain\Engagement\Models\Reaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reaction>
 */
class ReactionFactory extends Factory
{
    protected $model = Reaction::class;

    public function definition(): array
    {
        $reactable = Post::factory()->create();

        return [
            'user_id' => User::factory(),
            'reactable_type' => $reactable->getMorphClass(),
            'reactable_id' => $reactable->id,
            'type' => fake()->randomElement(ReactionType::cases()),
        ];
    }

    public function for(mixed $reactable): static
    {
        return $this->state(fn (array $attributes) => [
            'reactable_type' => $reactable->getMorphClass(),
            'reactable_id' => $reactable->id,
        ]);
    }
}
