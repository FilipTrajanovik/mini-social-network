<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\PostMedia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreatePostAction
{
    /**
     * @param  array<int, array{file_path: string, type: \App\Domain\Content\Enums\MediaType, display_order: int, alt_text?: string|null}>  $mediaItems
     */
    public function execute(User $user, string $body, array $mediaItems = []): Post
    {
        return DB::transaction(function () use ($user, $body, $mediaItems): Post {
            $post = Post::create([
                'user_id' => $user->id,
                'body' => $body,
            ]);

            foreach ($mediaItems as $item) {
                PostMedia::create([
                    'post_id' => $post->id,
                    'file_path' => $item['file_path'],
                    'type' => $item['type'],
                    'display_order' => $item['display_order'],
                    'alt_text' => $item['alt_text'] ?? null,
                ]);
            }

            return $post->load('media');
        });
    }
}
