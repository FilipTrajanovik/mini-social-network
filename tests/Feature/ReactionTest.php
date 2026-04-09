<?php

namespace Tests\Feature;

use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\FeedService;
use App\Domain\Engagement\Actions\ToggleReactionAction;
use App\Domain\Engagement\Enums\ReactionType;
use App\Domain\Engagement\Models\Reaction;
use App\Domain\IdentityAndAccess\Actions\ToggleFollowAction;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ReactionTest extends TestCase
{
    use RefreshDatabase;

    // ── 1. reaction_can_be_created ──────────────────────────────────────────────

    public function test_reaction_can_be_created(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $counts = app(ToggleReactionAction::class)->execute($user, $post, ReactionType::Like);

        $this->assertDatabaseHas('reactions', [
            'user_id'        => $user->id,
            'reactable_type' => $post->getMorphClass(),
            'reactable_id'   => $post->id,
            'type'           => 'like',
        ]);
        $this->assertEquals(['like' => 1], $counts);
    }

    // ── 2. reaction_toggles_off_with_same_type ──────────────────────────────────

    public function test_reaction_toggles_off_with_same_type(): void
    {
        $user   = User::factory()->create();
        $post   = Post::factory()->create();
        $action = app(ToggleReactionAction::class);

        $action->execute($user, $post, ReactionType::Like);
        $counts = $action->execute($user, $post, ReactionType::Like);

        $this->assertDatabaseMissing('reactions', [
            'user_id'      => $user->id,
            'reactable_id' => $post->id,
        ]);
        $this->assertEmpty($counts);
        $this->assertEquals(0, Reaction::count());
    }

    // ── 3. reaction_type_can_be_changed ────────────────────────────────────────

    public function test_reaction_type_can_be_changed(): void
    {
        $user   = User::factory()->create();
        $post   = Post::factory()->create();
        $action = app(ToggleReactionAction::class);

        $action->execute($user, $post, ReactionType::Like);
        $counts = $action->execute($user, $post, ReactionType::Love);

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

    // ── 4. self_follow_is_prevented ────────────────────────────────────────────

    public function test_self_follow_is_prevented(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A user cannot follow themselves.');

        $user = User::factory()->create();

        app(ToggleFollowAction::class)->execute($user, $user);
    }

    // ── 5. feed_only_shows_followed_users_posts ─────────────────────────────────

    public function test_feed_only_shows_followed_users_posts(): void
    {
        $user           = User::factory()->create();
        $followedUser   = User::factory()->create();
        $unfollowedUser = User::factory()->create();

        Follow::factory()->create([
            'follower_id'  => $user->id,
            'following_id' => $followedUser->id,
        ]);

        $followedPost   = Post::factory()->create(['user_id' => $followedUser->id]);
        $unfollowedPost = Post::factory()->create(['user_id' => $unfollowedUser->id]);

        $feed    = app(FeedService::class)->getFeed($user);
        $feedIds = collect($feed->items())->pluck('id');

        $this->assertContains($followedPost->id, $feedIds);
        $this->assertNotContains($unfollowedPost->id, $feedIds);
    }
}
