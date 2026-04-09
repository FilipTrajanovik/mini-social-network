<?php

namespace Tests\Feature;

use App\Domain\IdentityAndAccess\Actions\ToggleFollowAction;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    private ToggleFollowAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new ToggleFollowAction();
    }

    public function test_user_can_follow_another_user(): void
    {
        $follower = User::factory()->create();
        $target   = User::factory()->create();

        $result = $this->action->execute($follower, $target);

        $this->assertTrue($result);
        $this->assertDatabaseHas('follows', [
            'follower_id'  => $follower->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_user_can_unfollow(): void
    {
        $follower = User::factory()->create();
        $target   = User::factory()->create();

        Follow::factory()->create([
            'follower_id'  => $follower->id,
            'following_id' => $target->id,
        ]);

        $result = $this->action->execute($follower, $target);

        $this->assertFalse($result);
        $this->assertDatabaseMissing('follows', [
            'follower_id'  => $follower->id,
            'following_id' => $target->id,
        ]);
    }

    public function test_self_follow_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A user cannot follow themselves.');

        $user = User::factory()->create();

        $this->action->execute($user, $user);
    }
}
