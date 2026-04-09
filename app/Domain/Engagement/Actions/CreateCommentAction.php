<?php

namespace App\Domain\Engagement\Actions;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Models\Comment;
use App\Models\User;
use InvalidArgumentException;

class CreateCommentAction
{
    public function execute(User $user, Post $post, string $body, ?string $parentCommentId = null): Comment
    {
        if ($parentCommentId !== null) {
            $parent = Comment::findOrFail($parentCommentId);

            if ($parent->post_id !== $post->id) {
                throw new InvalidArgumentException('Parent comment does not belong to the given post.');
            }

            // Flatten to one level: if the parent is itself a reply, use its parent instead.
            if ($parent->parent_comment_id !== null) {
                $parentCommentId = $parent->parent_comment_id;
            }
        }

        return Comment::create([
            'user_id' => $user->id,
            'post_id' => $post->id,
            'parent_comment_id' => $parentCommentId,
            'body' => $body,
        ]);
    }
}
