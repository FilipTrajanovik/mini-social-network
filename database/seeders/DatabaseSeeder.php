<?php

namespace Database\Seeders;

use App\Domain\Content\Enums\MediaType;
use App\Domain\Content\Models\Post;
use App\Domain\Content\Models\PostMedia;
use App\Domain\Engagement\Enums\ReactionType;
use App\Domain\Engagement\Models\Comment;
use App\Domain\Engagement\Models\Reaction;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Domain\IdentityAndAccess\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Users + Profiles ──────────────────────────────────────────────
        $users = User::factory(12)->create();

        foreach ($users as $user) {
            $seed = Str::slug($user->email);
            $id   = $user->id;

            Profile::create([
                'user_id'        => $user->id,
                'bio'            => fake()->sentences(fake()->numberBetween(1, 3), true),
                'avatar_url'     => "https://i.pravatar.cc/150?u={$user->email}",
                'cover_image_url'=> "https://picsum.photos/seed/{$id}/800/300",
                'location'       => fake()->city() . ', ' . fake()->country(),
                'website'        => fake()->optional(0.6)->url(),
            ]);
        }

        // ── 2. Follows (3-5 per user, no self-follows) ───────────────────────
        $userIds = $users->pluck('id')->all();

        foreach ($users as $user) {
            $others   = array_values(array_filter($userIds, fn ($id) => $id !== $user->id));
            $count    = fake()->numberBetween(3, 5);
            $targets  = array_slice(collect($others)->shuffle()->all(), 0, $count);
            $followed = [];

            foreach ($targets as $targetId) {
                $key = $user->id . '|' . $targetId;
                if (! in_array($key, $followed, true)) {
                    Follow::create([
                        'follower_id'  => $user->id,
                        'following_id' => $targetId,
                    ]);
                    $followed[] = $key;
                }
            }
        }

        // ── 3. Posts (30+) with varied media ─────────────────────────────────
        $posts = collect();

        // Distribute ~3 posts per user, shuffled types
        foreach ($users as $user) {
            $postCount = fake()->numberBetween(2, 4);

            for ($i = 0; $i < $postCount; $i++) {
                $post = Post::create([
                    'user_id' => $user->id,
                    'body'    => fake()->paragraphs(fake()->numberBetween(1, 3), true),
                ]);

                $mediaType = fake()->randomElement(['none', 'one_image', 'two_images', 'three_images', 'video']);

                match ($mediaType) {
                    'one_image' => $this->attachImages($post, 1),
                    'two_images' => $this->attachImages($post, 2),
                    'three_images' => $this->attachImages($post, 3),
                    'video' => $this->attachVideo($post),
                    default => null,
                };

                $posts->push($post);
            }
        }

        // Pad to at least 30 posts if under
        while ($posts->count() < 30) {
            $user = $users->random();
            $post = Post::create([
                'user_id' => $user->id,
                'body'    => fake()->paragraphs(2, true),
            ]);
            $this->attachImages($post, 1);
            $posts->push($post);
        }

        // ── 4. Reactions on Posts ────────────────────────────────────────────
        $reactionTypes = ReactionType::cases();

        foreach ($posts as $post) {
            // 3-8 unique users react to each post
            $reactors = $users->random(fake()->numberBetween(3, 8));
            $seen     = [];

            foreach ($reactors as $reactor) {
                $key = $reactor->id . '|' . $post->id;
                if (in_array($key, $seen, true)) {
                    continue;
                }
                $seen[] = $key;

                Reaction::create([
                    'user_id'        => $reactor->id,
                    'reactable_type' => $post->getMorphClass(),
                    'reactable_id'   => $post->id,
                    'type'           => fake()->randomElement($reactionTypes)->value,
                ]);
            }
        }

        // ── 5. Comments (2-5 per post) + Replies (1-2 per comment) ──────────
        $allComments = collect();

        foreach ($posts as $post) {
            $commentCount = fake()->numberBetween(2, 5);

            for ($i = 0; $i < $commentCount; $i++) {
                $commenter = $users->random();

                $comment = Comment::create([
                    'post_id'           => $post->id,
                    'user_id'           => $commenter->id,
                    'parent_comment_id' => null,
                    'body'              => fake()->sentences(fake()->numberBetween(1, 3), true),
                ]);

                $allComments->push($comment);

                // 60% chance of having replies
                if (fake()->boolean(60)) {
                    $replyCount = fake()->numberBetween(1, 2);

                    for ($j = 0; $j < $replyCount; $j++) {
                        $replier = $users->random();

                        $reply = Comment::create([
                            'post_id'           => $post->id,
                            'user_id'           => $replier->id,
                            'parent_comment_id' => $comment->id,
                            'body'              => fake()->sentences(fake()->numberBetween(1, 2), true),
                        ]);

                        $allComments->push($reply);
                    }
                }
            }
        }

        // ── 6. Reactions on Comments (polymorphic) ───────────────────────────
        // React to ~40% of comments
        foreach ($allComments->random((int) ($allComments->count() * 0.4)) as $comment) {
            $reactorCount = fake()->numberBetween(1, 4);
            $reactors     = $users->random($reactorCount);
            $seen         = [];

            foreach ($reactors as $reactor) {
                $key = $reactor->id . '|' . $comment->id;
                if (in_array($key, $seen, true)) {
                    continue;
                }
                $seen[] = $key;

                Reaction::create([
                    'user_id'        => $reactor->id,
                    'reactable_type' => $comment->getMorphClass(),
                    'reactable_id'   => $comment->id,
                    'type'           => fake()->randomElement($reactionTypes)->value,
                ]);
            }
        }
    }

    private function attachImages(Post $post, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $seed = fake()->unique()->word() . fake()->randomNumber(4);

            PostMedia::create([
                'post_id'       => $post->id,
                'file_path'     => "https://picsum.photos/seed/{$seed}/600/400",
                'type'          => MediaType::Image->value,
                'display_order' => $i,
                'alt_text'      => fake()->optional(0.7)->sentence(),
            ]);
        }
    }

    private function attachVideo(Post $post): void
    {
        PostMedia::create([
            'post_id'       => $post->id,
            'file_path'     => 'https://www.w3schools.com/html/mov_bbb.mp4',
            'type'          => MediaType::Video->value,
            'display_order' => 0,
            'alt_text'      => null,
        ]);
    }
}
