<?php

namespace App\Domain\Content\Services;

use App\Domain\Content\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FeedService
{
    public function getFeed(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $followingIds = $user->following()->pluck('following_id');

        if ($followingIds->isEmpty()) {
            return $this->popularPosts($perPage);
        }

        return Post::whereIn('user_id', $followingIds)
            ->with([
                'user.profile',
                'media',
                'reactions',
                'comments',
            ])
            ->withCount('comments')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    private function popularPosts(int $perPage): LengthAwarePaginator
    {
        return Post::with([
            'user.profile',
            'media',
            'reactions',
            'comments',
        ])
            ->withCount(['comments', 'reactions'])
            ->orderByDesc('reactions_count')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
