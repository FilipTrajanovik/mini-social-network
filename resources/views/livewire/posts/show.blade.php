<?php

use App\Domain\Content\Actions\DeletePostAction;
use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Actions\ToggleReactionAction;
use App\Domain\Engagement\Enums\ReactionType;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;

new class extends Component {
    public Post $post;
    public bool $editing  = false;
    public string $editBody = '';

    public function mount(Post $post): void
    {
        $this->post = $post->load(['user.profile', 'media', 'reactions', 'comments']);
    }

    public function deletePost(): void
    {
        if (auth()->id() !== $this->post->user_id) {
            abort(403);
        }
        app(DeletePostAction::class)->execute($this->post);
        $this->redirect(route('feed'), navigate: true);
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
}; ?>

<div>
  {{-- Back link --}}
  <div class="px-4 py-3 flex items-center gap-3" style="border-bottom:1px solid var(--border)">
    <a href="{{ route('feed') }}"
       class="text-sm font-medium transition"
       style="color:var(--text-2)"
       onmouseover="this.style.color='var(--text-1)'"
       onmouseout="this.style.color='var(--text-2)'">
      ← Back
    </a>
    <span class="font-bold text-[17px]" style="color:var(--text-1)">Post</span>
  </div>

  {{-- Post --}}
  <div class="px-4 py-4" style="border-bottom:1px solid var(--border);overflow:visible">
    <div class="flex items-start gap-3">
      {{-- Avatar --}}
      <div class="flex-shrink-0">
        @if($post->user->profile?->avatar_url)
          <img src="{{ $post->user->profile->avatar_url }}"
               class="w-10 h-10 rounded-full object-cover" alt="{{ $post->user->name }}">
        @else
          <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-sm font-bold"
               style="background:var(--accent)">
            {{ strtoupper(substr($post->user->name, 0, 2)) }}
          </div>
        @endif
      </div>

      <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between gap-2">
          <div>
            <a href="{{ route('profile.show', $post->user) }}"
               class="font-bold text-[15px] hover:underline"
               style="color:var(--text-1)">{{ $post->user->name }}</a>
            <p class="text-[13px]" style="color:var(--text-2)">
              &#64;{{ strtolower(str_replace(' ', '', $post->user->name)) }}
            </p>
          </div>

          @if(auth()->check() && auth()->id() === $post->user_id)
            <div class="flex items-center gap-2 flex-shrink-0">
              @if(!$editing)
                <button wire:click="editPost"
                        class="px-3 py-1.5 text-sm rounded-full transition border"
                        style="border-color:var(--border);color:var(--text-2)"
                        onmouseover="this.style.background='var(--bg-hover)'"
                        onmouseout="this.style.background='transparent'">Edit</button>
              @endif
              <button wire:click="deletePost"
                      wire:confirm="Delete this post?"
                      class="px-3 py-1.5 text-sm rounded-full transition text-red-400 border border-red-400/30"
                      onmouseover="this.style.background='rgba(248,113,113,0.1)'"
                      onmouseout="this.style.background='transparent'">Delete</button>
            </div>
          @endif
        </div>

        {{-- Body / inline edit --}}
        @if($editing)
          <div class="mt-3">
            <textarea wire:model="editBody" rows="5"
                      class="w-full rounded-xl px-4 py-3 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-violet-500"
                      style="background:var(--bg-input);border:1px solid var(--border);color:var(--text-1)">
            </textarea>
            @error('editBody') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            <div class="flex gap-2 mt-2">
              <button wire:click="updatePost"
                      class="px-4 py-1.5 text-sm font-semibold text-white rounded-full transition"
                      style="background:var(--accent)">Save</button>
              <button wire:click="cancelEdit"
                      class="px-4 py-1.5 text-sm rounded-full transition"
                      style="color:var(--text-2)">Cancel</button>
            </div>
          </div>
        @elseif($post->body)
          <p class="mt-2 text-[17px] leading-relaxed" style="color:var(--text-1)">{{ $post->body }}</p>
        @endif

        {{-- Media --}}
        @if($post->media->isNotEmpty())
          @php $mediaCount = $post->media->count(); @endphp
          <div class="mt-3 rounded-2xl overflow-hidden {{ $mediaCount === 2 ? 'grid grid-cols-2 gap-0.5' : ($mediaCount >= 3 ? 'grid grid-cols-3 gap-0.5' : '') }}">
            @foreach($post->media as $media)
              @if($media->type->value === 'video')
                <video controls class="w-full bg-black {{ $mediaCount === 1 ? 'max-h-[500px] rounded-2xl' : 'h-48' }}">
                  <source src="{{ Storage::url($media->file_path) }}">
                </video>
              @else
                <img src="{{ Storage::url($media->file_path) }}"
                     alt="{{ $media->alt_text ?? '' }}"
                     class="w-full object-cover {{ $mediaCount === 1 ? 'max-h-[500px] rounded-2xl' : 'h-48' }}">
              @endif
            @endforeach
          </div>
        @endif

        {{-- Timestamp --}}
        <p class="mt-3 text-[13px]" style="color:var(--text-2)">
          {{ $post->created_at->format('g:i A · M j, Y') }}
        </p>
      </div>
    </div>

    {{-- Reaction counts --}}
    @if($post->reactions->isNotEmpty())
      @php
        $emojiMap = ['love' => '❤️', 'like' => '👍', 'laugh' => '😂', 'wow' => '😮', 'sad' => '😢', 'angry' => '😡'];
        $counts   = $post->reactions->groupBy(fn($r) => $r->type->value)->map->count();
      @endphp
      <div class="flex flex-wrap gap-1.5 mt-3 pt-3" style="border-top:1px solid var(--border)">
        @foreach($counts as $type => $count)
          <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium"
                style="background:var(--accent-bg);color:var(--text-1)">
            {{ $emojiMap[$type] ?? '👍' }} {{ $count }}
          </span>
        @endforeach
      </div>
    @endif

    {{-- Reaction bar --}}
    <div class="mt-3 pt-3 flex items-center gap-6" style="border-top:1px solid var(--border);position:relative;overflow:visible">
      <livewire:components.reaction-bar :post="$post" :key="'r-show-'.$post->id" />
      <a href="{{ route('posts.show', $post) }}"
         class="flex items-center gap-1.5 text-sm"
         style="color:var(--text-2)">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        {{ $post->comments->count() }} Comments
      </a>
    </div>
  </div>

  {{-- Comments section --}}
  <div class="px-4 pt-4">
    <livewire:components.comment-thread :postId="$post->id" :key="'ct-'.$post->id" />
  </div>

</div>
