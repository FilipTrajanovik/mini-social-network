<?php

namespace Tests\Feature;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Actions\ToggleReactionAction;
use App\Domain\Engagement\Enums\ReactionType;
use App\Domain\Engagement\Models\Comment;
use App\Domain\Engagement\Models\Reaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactionToggleTest extends TestCase
{
    use RefreshDatabase;

    private ToggleReactionAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ToggleReactionAction();
    }

    public function test_user_can_react_to_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $counts = $this->action->execute($user, $post, ReactionType::Like);

        $this->assertDatabaseHas('reactions', [
            'user_id'        => $user->id,
            'reactable_type' => $post->getMorphClass(),
            'reactable_id'   => $post->id,
            'type'           => 'like',
        ]);
        $this->assertEquals(['like' => 1], $counts);
    }

    public function test_user_reacts_with_same_type_again_deletes_reaction(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->action->execute($user, $post, ReactionType::Like);
        $counts = $this->action->execute($user, $post, ReactionType::Like);

        $this->assertDatabaseMissing('reactions', [
            'user_id'      => $user->id,
            'reactable_id' => $post->id,
        ]);
        $this->assertEmpty($counts);
    }

    public function test_user_changes_reaction_type_updates_existing(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $this->action->execute($user, $post, ReactionType::Like);
        $counts = $this->action->execute($user, $post, ReactionType::Love);

        $this->assertDatabaseHas('reactions', [
            'user_id'      => $user->id,
            'reactable_id' => $post->id,
            'type'         => 'love',
        ]);
        $this->assertDatabaseMissing('reactions', [
            'user_id'      => $user->id,
            'reactable_id' => $post->id,
            'type'         => 'like',
        ]);
        $this->assertEquals(1, Reaction::count());
        $this->assertEquals(['love' => 1], $counts);
    }

    public function test_reaction_counts_correct_after_each_operation(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $post  = Post::factory()->create();

        $counts = $this->action->execute($user1, $post, ReactionType::Like);
        $this->assertEquals(['like' => 1], $counts);

        $counts = $this->action->execute($user2, $post, ReactionType::Love);
        $this->assertEqualsCanonicalizing(['like' => 1, 'love' => 1], $counts);

        $counts = $this->action->execute($user1, $post, ReactionType::Love);
        $this->assertEquals(['love' => 2], $counts);

        $counts = $this->action->execute($user1, $post, ReactionType::Love);
        $this->assertEquals(['love' => 1], $counts);
    }

    public function test_user_can_react_to_a_comment_polymorphic(): void
    {
        $user    = User::factory()->create();
        $post    = Post::factory()->create();
        $comment = Comment::factory()->create(['post_id' => $post->id]);

        $counts = $this->action->execute($user, $comment, ReactionType::Laugh);

        $this->assertDatabaseHas('reactions', [
            'user_id'        => $user->id,
            'reactable_type' => $comment->getMorphClass(),
            'reactable_id'   => $comment->id,
            'type'           => 'laugh',
        ]);
        $this->assertEquals(['laugh' => 1], $counts);
    }
}
