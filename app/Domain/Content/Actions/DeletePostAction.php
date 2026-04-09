<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\Post;

class DeletePostAction
{
    public function execute(Post $post): void
    {
        $post->delete();
    }
}
