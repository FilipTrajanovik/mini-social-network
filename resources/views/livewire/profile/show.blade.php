<?php

use App\Domain\Content\Models\Post;
use App\Domain\IdentityAndAccess\Actions\ToggleFollowAction;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public User $user;
    public int  $postsCount     = 0;
    public int  $followersCount = 0;
    public int  $followingCount = 0;
    public bool $isFollowing    = false;

    public function mount(User $user): void
    {
        $this->user           = $user->load('profile');
        $this->postsCount     = $user->posts()->count();
        $this->followersCount = $user->followers()->count();
        $this->followingCount = $user->following()->count();

        if (auth()->check() && auth()->id() !== $user->id) {
            $this->isFollowing = Follow::where('follower_id', auth()->id())
                ->where('following_id', $user->id)
                ->exists();
        }
    }

    public function toggleFollow(): void
    {
        if (! auth()->check() || auth()->id() === $this->user->id) {
            return;
        }

        $followed = app(ToggleFollowAction::class)->execute(auth()->user(), $this->user);

        if ($followed) {
            $this->followersCount++;
            $this->isFollowing = true;
        } else {
            $this->followersCount = max(0, $this->followersCount - 1);
            $this->isFollowing    = false;
        }
    }

    public function posts(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Post::where('user_id', $this->user->id)
            ->with(['user.profile', 'media', 'reactions', 'comments'])
            ->withCount(['comments', 'reactions'])
            ->latest()
            ->paginate(15);
    }
}; ?>

<div>

  {{-- Cover image --}}
  <div class="h-48 bg-[#273340] relative">
    @if($user->profile?->cover_image_url)
      <img src="{{ Storage::url($user->profile->cover_image_url) }}"
           class="w-full h-full object-cover absolute inset-0" alt="Cover">
    @endif

    {{-- Follow / Edit button positioned top-right of cover --}}
    <div class="absolute bottom-3 right-4">
      @if(auth()->check() && auth()->id() === $user->id)
        <a href="{{ route('profile.edit') }}"
           class="px-5 py-2 rounded-full text-sm font-bold border border-[#2f3b46]
                  text-[#e7e9ea] bg-[#15202b]/80 hover:bg-[#22303c] transition-colors">
          Edit Profile
        </a>
      @elseif(auth()->check())
        <button wire:click="toggleFollow"
                class="px-5 py-2 rounded-full font-bold text-sm transition-colors
                       {{ $isFollowing
                         ? 'border border-[#6d28d9] text-[#6d28d9] hover:bg-[#6d28d9]/10'
                         : 'bg-[#6d28d9] hover:bg-[#5b21b6] text-white' }}">
          {{ $isFollowing ? 'Following' : 'Follow' }}
        </button>
      @endif
    </div>
  </div>

  {{-- Avatar --}}
  <div class="px-4" style="margin-top:-40px">
    <div class="w-20 h-20 rounded-full border-4 border-[#15202b] overflow-hidden
                bg-[#6d28d9] shrink-0">
      @if($user->profile?->avatar_url)
        <img src="{{ $user->profile->avatar_url }}"
             class="w-full h-full object-cover" alt="{{ $user->name }}">
      @else
        <div class="w-full h-full flex items-center justify-center text-white text-2xl font-bold">
          {{ strtoupper(substr($user->name, 0, 1)) }}
        </div>
      @endif
    </div>
  </div>

  {{-- Info section --}}
  <div class="pt-3 px-4 pb-3 border-b border-[#2f3b46]">
    <h1 class="text-xl font-bold text-[#e7e9ea]">{{ $user->name }}</h1>
    <p class="text-[#8b98a5] text-sm">&#64;{{ strtolower(str_replace(' ', '', $user->name)) }}</p>

    @if($user->profile?->bio)
      <p class="mt-2 text-[15px] text-[#e7e9ea] leading-relaxed">{{ $user->profile->bio }}</p>
    @endif

    <div class="flex flex-wrap gap-3 mt-2 text-sm text-[#8b98a5]">
      @if($user->profile?->location)
        <span>📍 {{ $user->profile->location }}</span>
      @endif
      @if($user->profile?->website)
        <a href="{{ $user->profile->website }}" target="_blank" rel="noopener noreferrer"
           class="text-[#6d28d9] hover:underline">
          🔗 {{ str_replace(['https://', 'http://'], '', rtrim($user->profile->website, '/')) }}
        </a>
      @endif
    </div>

    {{-- Stats --}}
    <div class="flex gap-4 mt-3 text-sm">
      <span>
        <span class="font-bold text-[#e7e9ea]">{{ number_format($postsCount) }}</span>
        <span class="text-[#8b98a5]"> Posts</span>
      </span>
      <span>
        <span class="font-bold text-[#e7e9ea]">{{ number_format($followersCount) }}</span>
        <span class="text-[#8b98a5]"> Followers</span>
      </span>
      <span>
        <span class="font-bold text-[#e7e9ea]">{{ number_format($followingCount) }}</span>
        <span class="text-[#8b98a5]"> Following</span>
      </span>
    </div>
  </div>

  {{-- Tabs --}}
  <div class="flex border-b border-[#2f3b46]">
    <button class="flex-1 py-3 text-sm font-semibold text-center border-b-2
                   border-[#6d28d9] text-[#6d28d9]">Posts</button>
    <button class="flex-1 py-3 text-sm font-semibold text-center text-[#8b98a5]
                   hover:text-[#e7e9ea] transition-colors">Replies</button>
    <button class="flex-1 py-3 text-sm font-semibold text-center text-[#8b98a5]
                   hover:text-[#e7e9ea] transition-colors">Media</button>
  </div>

  {{-- User's own posts --}}
  @php $posts = $this->posts(); @endphp

  @forelse($posts as $post)
    <livewire:components.post-card :post="$post" :key="$post->id" />
  @empty
    <div class="text-center py-16 text-[#8b98a5]">
      <p class="text-lg font-semibold mb-1">No posts yet</p>
      @if(auth()->check() && auth()->id() === $user->id)
        <a href="{{ route('posts.create') }}"
           class="inline-block mt-3 px-6 py-2.5 rounded-full text-white text-sm font-semibold
                  bg-[#6d28d9] hover:bg-[#5b21b6] transition-colors">
          Create your first post
        </a>
      @endif
    </div>
  @endforelse

  @if($posts->hasPages())
    <div class="px-4 py-4">{{ $posts->links() }}</div>
  @endif

</div>
