<?php

use App\Domain\Content\Services\FeedService;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public function feed(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return app(FeedService::class)->getFeed(auth()->user(), 15);
    }
}; ?>

<div>
  {{-- Sticky header --}}
  <div class="sticky top-0 z-10 bg-[#15202b]/80 backdrop-blur-md border-b border-[#2f3b46] px-4 py-3">
      <h1 class="text-xl font-bold text-[#e7e9ea]">Home</h1>
  </div>

  {{-- Composer bar --}}
  <a href="{{ route('posts.create') }}"
     class="flex items-center gap-3 px-4 py-3 border-b border-[#2f3b46] hover:bg-[#22303c] transition-colors">
      @if(auth()->user()->profile?->avatar_url)
          <img src="{{ auth()->user()->profile->avatar_url }}"
               class="w-10 h-10 rounded-full object-cover shrink-0" alt="">
      @else
          <div class="w-10 h-10 rounded-full bg-[#6d28d9] flex items-center justify-center text-white font-bold shrink-0">
              {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
          </div>
      @endif
      <span class="text-[#8b98a5] text-[17px]">What's on your mind?</span>
  </a>

  {{-- Posts --}}
  @php $posts = $this->feed(); @endphp

  @forelse($posts as $post)
    <livewire:components.post-card :post="$post" :key="$post->id" />
  @empty
    <div class="text-center py-20 text-[#8b98a5]">
      <p class="text-lg font-medium mb-2">No posts yet</p>
      <p class="text-sm mb-4">Follow people or create your first post</p>
      <a href="{{ route('posts.create') }}"
         class="inline-block px-6 py-2.5 rounded-full bg-[#6d28d9] hover:bg-[#5b21b6]
                text-white font-semibold text-sm transition-colors">
        Create Post
      </a>
    </div>
  @endforelse

  @if($posts->hasPages())
    <div class="px-4 py-4">{{ $posts->links() }}</div>
  @endif
</div>
