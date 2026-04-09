<?php

namespace Tests\Feature;

use App\Domain\Content\Models\Post;
use App\Domain\Content\Services\FeedService;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    private FeedService $feedService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->feedService = new FeedService();
    }

    public function test_feed_only_shows_posts_from_followed_users(): void
    {
        $user           = User::factory()->create();
        $followedUser   = User::factory()->create();
        $unfollowedUser = User::factory()->create();

        Follow::factory()->create([
            'follower_id'  => $user->id,
            'following_id' => $followedUser->id,
        ]);

        $followedPost = Post::factory()->create(['user_id' => $followedUser->id]);
        Post::factory()->create(['user_id' => $unfollowedUser->id]);

        $feed    = $this->feedService->getFeed($user);
        $feedIds = collect($feed->items())->pluck('id');

        $this->assertCount(1, $feed->items());
        $this->assertContains($followedPost->id, $feedIds);
    }

    public function test_feed_does_not_show_posts_from_unfollowed_users(): void
    {
        $user           = User::factory()->create();
        $followedUser   = User::factory()->create();
        $unfollowedUser = User::factory()->create();

        Follow::factory()->create([
            'follower_id'  => $user->id,
            'following_id' => $followedUser->id,
        ]);

        Post::factory()->create(['user_id' => $followedUser->id]);
        $unfollowedPost = Post::factory()->create(['user_id' => $unfollowedUser->id]);

        $feed    = $this->feedService->getFeed($user);
        $feedIds = collect($feed->items())->pluck('id');

        $this->assertNotContains($unfollowedPost->id, $feedIds);
    }

    public function test_feed_falls_back_to_popular_posts_when_user_follows_nobody(): void
    {
        $user = User::factory()->create();
        Post::factory()->count(3)->create();

        $feed = $this->feedService->getFeed($user);

        $this->assertEquals(3, $feed->total());
        $this->assertCount(3, $feed->items());
    }
}
