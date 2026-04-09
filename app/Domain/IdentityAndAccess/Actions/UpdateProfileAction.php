<?php

namespace App\Domain\IdentityAndAccess\Actions;

use App\Domain\IdentityAndAccess\Models\Profile;

class UpdateProfileAction
{
    public function execute(Profile $profile, array $data): Profile
    {
        $profile->update(array_filter([
            'bio' => $data['bio'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
            'cover_image_url' => $data['cover_image_url'] ?? null,
            'location' => $data['location'] ?? null,
            'website' => $data['website'] ?? null,
        ], fn (mixed $value): bool => $value !== null));

        return $profile->fresh();
    }
}
