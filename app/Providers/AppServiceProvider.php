<?php

namespace App\Providers;

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Models\Comment;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'Post'    => Post::class,
            'Comment' => Comment::class,
        ]);
    }
}
