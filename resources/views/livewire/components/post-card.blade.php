<?php

use App\Domain\Content\Actions\DeletePostAction;
use App\Domain\Content\Models\Post;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;

new class extends Component {
    public Post $post;
    public bool $editing  = false;
    public string $editBody = '';

    public function mount(Post $post): void
    {
        $this->post = $post;
    }

    public function editPost(): void
    {
        if (auth()->id() !== $this->post->user_id) {
            abort(403);
        }
        $this->editBody = $this->post->body ?? '';
        $this->editing  = true;
    }

    public function updatePost(): void
    {
        if (auth()->id() !== $this->post->user_id) {
            abort(403);
        }
        $this->validate(['editBody' => 'required|string|max:5000']);
        $this->post->update(['body' => $this->editBody]);
        $this->editing = false;
    }

    public function cancelEdit(): void
    {
        $this->editing  = false;
        $this->editBody = '';
    }

    public function deletePost(): void
    {
        if (auth()->id() !== $this->post->user_id) {
            abort(403);
        }
        app(DeletePostAction::class)->execute($this->post);
        $this->dispatch('post-deleted', postId: $this->post->id);
    }
}; ?>

<div class="flex gap-3 px-4 py-3 border-b border-[#2f3b46] hover:bg-[#22303c]/30 transition-colors">

  {{-- Avatar --}}
  <div class="shrink-0">
    @if($post->user->profile?->avatar_url)
      <img src="{{ $post->user->profile->avatar_url }}"
           class="w-10 h-10 rounded-full object-cover" alt="{{ $post->user->name }}">
    @else
      <div class="w-10 h-10 rounded-full bg-[#6d28d9] flex items-center justify-center text-white text-sm font-bold">
        {{ strtoupper(substr($post->user->name, 0, 1)) }}
      </div>
    @endif
  </div>

  <div class="flex-1 min-w-0">

    {{-- Author row + 3-dot menu --}}
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-baseline gap-1.5 flex-wrap min-w-0">
        <a href="{{ route('profile.show', $post->user) }}"
           class="font-semibold text-[15px] text-[#e7e9ea] hover:underline truncate">
          {{ $post->user->name }}
        </a>
        <span class="text-[#8b98a5] text-[13px] shrink-0">
          &#64;{{ strtolower(str_replace(' ', '', $post->user->name)) }}
        </span>
        <span class="text-[#8b98a5]">·</span>
        <span class="text-[#8b98a5] text-sm shrink-0">
          {{ $post->created_at->diffForHumans() }}
        </span>
      </div>

      {{-- 3-dot menu for own posts --}}
      @if(auth()->check() && auth()->id() === $post->user_id)
        <div class="relative shrink-0" x-data="{ open: false }">
          <button @click="open = !open"
                  class="p-1 rounded-full text-[#8b98a5] hover:text-[#6d28d9]
                         hover:bg-[#6d28d9]/10 transition-colors">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
              <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
          </button>
          <div x-show="open"
               x-transition:enter="transition ease-out duration-100"
               x-transition:enter-start="opacity-0 scale-95"
               x-transition:enter-end="opacity-100 scale-100"
               x-transition:leave="transition ease-in duration-75"
               x-transition:leave-start="opacity-100 scale-100"
               x-transition:leave-end="opacity-0 scale-95"
               @click.outside="open = false"
               class="absolute right-0 mt-1 w-36 rounded-xl shadow-xl overflow-hidden z-50
                      bg-[#1e2732] border border-[#2f3b46]">
            <button wire:click="editPost" @click="open = false"
                    class="block w-full text-left px-4 py-2.5 text-sm text-[#e7e9ea]
                           hover:bg-[#22303c] transition-colors">Edit</button>
            <button wire:click="deletePost"
                    wire:confirm="Delete this post?"
                    @click="open = false"
                    class="block w-full text-left px-4 py-2.5 text-sm text-red-400
                           hover:bg-[#22303c] transition-colors">Delete</button>
          </div>
        </div>
      @endif
    </div>

    {{-- Post body / inline edit --}}
    @if($editing)
      <div class="mt-2">
        <textarea
          wire:model="editBody"
          rows="3"
          class="w-full rounded-xl px-4 py-3 text-sm resize-none
                 bg-[#273340] border border-[#2f3b46] text-[#e7e9ea]
                 focus:outline-none focus:ring-2 focus:ring-violet-500"
        ></textarea>
        @error('editBody') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        <div class="flex gap-2 mt-2">
          <button wire:click="updatePost"
                  class="px-4 py-1.5 text-sm font-semibold text-white rounded-full
                         bg-[#6d28d9] hover:bg-[#5b21b6] transition-colors">Save</button>
          <button wire:click="cancelEdit"
                  class="px-4 py-1.5 text-sm rounded-full text-[#8b98a5]
                         hover:bg-[#22303c] transition-colors">Cancel</button>
        </div>
      </div>
    @elseif($post->body)
      <p class="mt-1 text-[15px] leading-relaxed text-[#e7e9ea]">{{ $post->body }}</p>
    @endif

    {{-- Media grid --}}
    @if($post->media->isNotEmpty())
      @php $mediaCount = $post->media->count(); @endphp
      <div class="mt-2 rounded-xl overflow-hidden
                  {{ $mediaCount === 2 ? 'grid grid-cols-2 gap-0.5' : ($mediaCount >= 3 ? 'grid grid-cols-3 gap-0.5' : '') }}">
        @foreach($post->media as $media)
          @if($media->type->value === 'video')
            <video controls class="w-full bg-black {{ $mediaCount === 1 ? 'max-h-80 rounded-xl' : 'h-44' }}">
              <source src="{{ Storage::url($media->file_path) }}">
            </video>
          @else
            <img src="{{ Storage::url($media->file_path) }}"
                 alt="{{ $media->alt_text ?? '' }}"
                 class="w-full object-cover {{ $mediaCount === 1 ? 'max-h-96 rounded-xl' : 'h-44' }}">
          @endif
        @endforeach
      </div>
    @endif

    {{-- Action bar --}}
    <div class="flex items-center justify-between mt-3 text-[#8b98a5] max-w-[400px]"
         style="overflow:visible;position:relative">

      {{-- React --}}
      <livewire:components.reaction-bar :post="$post" :key="'r-'.$post->id" />

      {{-- Comment --}}
      <a href="{{ route('posts.show', $post) }}"
         class="flex items-center gap-2 hover:text-[#6d28d9] transition-colors text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        {{ $post->comments_count ?? $post->comments->count() }}
      </a>

      {{-- Repost --}}
      <button class="flex items-center gap-2 hover:text-[#6d28d9] transition-colors text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
        </svg>
      </button>

    </div>
  </div>
</div>
