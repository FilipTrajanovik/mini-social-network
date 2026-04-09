<?php

namespace Tests\Feature;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Actions\CreateCommentAction;
use App\Domain\Engagement\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private CreateCommentAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new CreateCommentAction();
    }

    public function test_user_can_comment_on_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $comment = $this->action->execute($user, $post, 'Hello world');

        $this->assertDatabaseHas('comments', [
            'user_id'           => $user->id,
            'post_id'           => $post->id,
            'body'              => 'Hello world',
            'parent_comment_id' => null,
        ]);
        $this->assertNull($comment->parent_comment_id);
    }

    public function test_user_can_reply_to_a_comment(): void
    {
        $user          = User::factory()->create();
        $post          = Post::factory()->create();
        $parentComment = Comment::factory()->create(['post_id' => $post->id]);

        $reply = $this->action->execute($user, $post, 'My reply', $parentComment->id);

        $this->assertDatabaseHas('comments', [
            'user_id'           => $user->id,
            'post_id'           => $post->id,
            'parent_comment_id' => $parentComment->id,
            'body'              => 'My reply',
        ]);
        $this->assertEquals($parentComment->id, $reply->parent_comment_id);
    }

    public function test_reply_to_reply_is_stored_flat_under_original_parent(): void
    {
        $user       = User::factory()->create();
        $post       = Post::factory()->create();
        $topComment = Comment::factory()->create(['post_id' => $post->id]);
        $firstReply = Comment::factory()->create([
            'post_id'           => $post->id,
            'parent_comment_id' => $topComment->id,
        ]);

        // Passing a reply's ID as parent — action should flatten to the root parent
        $deepReply = $this->action->execute($user, $post, 'Deep reply', $firstReply->id);

        $this->assertEquals(
            $topComment->id,
            $deepReply->parent_comment_id,
            'Reply-to-reply must be stored flat under the original parent comment.'
        );
    }
}
