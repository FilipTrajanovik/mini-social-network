<?php

namespace App\Domain\IdentityAndAccess\Actions;

use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use InvalidArgumentException;

class ToggleFollowAction
{
    public function execute(User $follower, User $userToFollow): bool
    {
        if ($follower->id === $userToFollow->id) {
            throw new InvalidArgumentException('A user cannot follow themselves.');
        }

        $existing = Follow::where('follower_id', $follower->id)
            ->where('following_id', $userToFollow->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return false; // unfollowed
        }

        Follow::create([
            'follower_id' => $follower->id,
            'following_id' => $userToFollow->id,
        ]);

        return true; // followed
    }
}
