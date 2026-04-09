<?php

use App\Domain\Content\Models\Post;
use App\Domain\Engagement\Actions\CreateCommentAction;
use App\Domain\Engagement\Models\Comment;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;

new class extends Component {
    public string $postId;

    // BUG 4 FIX: single input state
    public string $commentBody  = '';
    public ?string $replyTo     = null;
    public string $replyToName  = '';

    // Feature 2: edit own comments
    public ?string $editingCommentId = null;
    public string $editCommentBody   = '';

    public function mount(string $postId): void
    {
        $this->postId = $postId;
    }

    #[Computed]
    public function comments(): \Illuminate\Database\Eloquent\Collection
    {
        return Comment::where('post_id', $this->postId)
            ->whereNull('parent_comment_id')
            ->with(['user', 'children.user'])
            ->oldest()
            ->get();
    }

    public function submitComment(): void
    {
        $this->validate([
            'commentBody' => 'required|string|max:2000',
        ]);

        Comment::create([
            'post_id'           => $this->postId,
            'user_id'           => auth()->id(),
            'parent_comment_id' => $this->replyTo,
            'body'              => trim($this->commentBody),
        ]);

        $this->commentBody = '';
        $this->replyTo     = null;
        $this->replyToName = '';

        unset($this->comments); // clears the computed cache so it re-fetches

        $this->dispatch('comment-submitted');
    }

    public function startReply(string $commentId, string $authorName): void
    {
        $this->replyTo     = $commentId;
        $this->replyToName = $authorName;
        $this->dispatch('focus-comment-input');
    }

    public function cancelReply(): void
    {
        $this->replyTo     = null;
        $this->replyToName = '';
    }

    public function deleteComment(string $commentId): void
    {
        $comment = Comment::findOrFail($commentId);
        if (auth()->id() !== $comment->user_id) {
            abort(403);
        }
        $comment->delete();
    }

    public function startEditComment(string $commentId): void
    {
        $comment = Comment::findOrFail($commentId);
        if (auth()->id() !== $comment->user_id) {
            abort(403);
        }
        $this->editingCommentId = $commentId;
        $this->editCommentBody  = $comment->body;
    }

    public function updateComment(): void
    {
        $this->validate(['editCommentBody' => 'required|string|max:2000']);
        $comment = Comment::findOrFail($this->editingCommentId);
        if (auth()->id() !== $comment->user_id) {
            abort(403);
        }
        $comment->update(['body' => $this->editCommentBody]);
        $this->editingCommentId = null;
        $this->editCommentBody  = '';
    }

    public function cancelEditComment(): void
    {
        $this->editingCommentId = null;
        $this->editCommentBody  = '';
    }
}; ?>

<div x-data
     x-on:focus-comment-input.window="$nextTick(() => $refs.commentInput?.focus())">

  {{-- Comments list --}}
  @foreach($this->comments as $comment)
    {{-- FIX 2: flex items-start + flex-shrink-0 on avatar --}}
    <div class="flex gap-3 items-start py-3" style="border-bottom:1px solid var(--border)" wire:key="comment-{{ $comment->id }}">

      {{-- FIX 2: fixed avatar size, flex-shrink-0 --}}
      @if($comment->user->profile?->avatar_url)
        <img src="{{ $comment->user->profile->avatar_url }}"
             class="w-8 h-8 rounded-full object-cover flex-shrink-0 mt-0.5"
             alt="{{ $comment->user->name }}">
      @else
        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 mt-0.5"
             style="background:var(--accent)">
          {{ strtoupper(substr($comment->user->name, 0, 2)) }}
        </div>
      @endif

      <div class="flex-1 min-w-0">
        <div class="rounded-2xl px-4 py-2.5" style="background:var(--bg-input)">
          <span class="font-semibold text-sm" style="color:var(--text-1)">{{ $comment->user->name }}</span>

          @if($editingCommentId === $comment->id)
            <textarea wire:model="editCommentBody" rows="2"
                      class="w-full mt-1.5 rounded-xl px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-violet-500"
                      style="background:var(--bg-base);border:1px solid var(--border);color:var(--text-1)">
            </textarea>
            @error('editCommentBody') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            <div class="flex gap-2 mt-1.5">
              <button wire:click="updateComment"
                      class="px-3 py-1 text-xs font-semibold text-white rounded-full transition"
                      style="background:var(--accent)">Save</button>
              <button wire:click="cancelEditComment"
                      class="px-3 py-1 text-xs rounded-full transition"
                      style="color:var(--text-2)">Cancel</button>
            </div>
          @else
            <p class="text-sm mt-0.5 leading-relaxed" style="color:var(--text-2)">{{ $comment->body }}</p>
          @endif
        </div>

        <div class="flex items-center gap-4 mt-1.5 ml-2 text-xs" style="color:var(--text-2)">
          <span>{{ $comment->created_at->diffForHumans() }}</span>
          @auth
            <button wire:click="startReply('{{ $comment->id }}', '{{ addslashes($comment->user->name) }}')"
                    class="font-medium transition hover:opacity-70">Reply</button>
            @if(auth()->id() === $comment->user_id)
              <button wire:click="startEditComment('{{ $comment->id }}')"
                      class="transition hover:opacity-70">Edit</button>
              <button wire:click="deleteComment('{{ $comment->id }}')"
                      class="transition text-red-400 hover:text-red-300">Delete</button>
            @endif
          @endauth
        </div>

        {{-- Nested replies --}}
        @if($comment->children->isNotEmpty())
          <div class="mt-3 space-y-2 pl-3" style="border-left:2px solid var(--accent)">
            @foreach($comment->children as $reply)
              <div class="flex gap-2 items-start" wire:key="reply-{{ $reply->id }}">
                {{-- FIX 2: smaller avatar, flex-shrink-0 --}}
                @if($reply->user->profile?->avatar_url)
                  <img src="{{ $reply->user->profile->avatar_url }}"
                       class="w-7 h-7 rounded-full object-cover flex-shrink-0 mt-0.5"
                       alt="{{ $reply->user->name }}">
                @else
                  <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 mt-0.5"
                       style="background:var(--accent)">
                    {{ strtoupper(substr($reply->user->name, 0, 2)) }}
                  </div>
                @endif
                <div class="flex-1 min-w-0">
                  <div class="rounded-2xl px-3 py-2" style="background:var(--bg-input)">
                    <span class="font-semibold text-sm" style="color:var(--text-1)">{{ $reply->user->name }}</span>

                    @if($editingCommentId === $reply->id)
                      <textarea wire:model="editCommentBody" rows="2"
                                class="w-full mt-1.5 rounded-xl px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-violet-500"
                                style="background:var(--bg-base);border:1px solid var(--border);color:var(--text-1)">
                      </textarea>
                      <div class="flex gap-2 mt-1.5">
                        <button wire:click="updateComment"
                                class="px-3 py-1 text-xs font-semibold text-white rounded-full transition"
                                style="background:var(--accent)">Save</button>
                        <button wire:click="cancelEditComment"
                                class="px-3 py-1 text-xs rounded-full transition"
                                style="color:var(--text-2)">Cancel</button>
                      </div>
                    @else
                      <p class="text-sm mt-0.5 leading-relaxed" style="color:var(--text-2)">{{ $reply->body }}</p>
                    @endif
                  </div>
                  <div class="flex items-center gap-4 mt-1 ml-2 text-xs" style="color:var(--text-2)">
                    <span>{{ $reply->created_at->diffForHumans() }}</span>
                    @if(auth()->check() && auth()->id() === $reply->user_id)
                      <button wire:click="startEditComment('{{ $reply->id }}')"
                              class="transition hover:opacity-70">Edit</button>
                      <button wire:click="deleteComment('{{ $reply->id }}')"
                              class="transition text-red-400 hover:text-red-300">Delete</button>
                    @endif
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </div>
  @endforeach

  @if($this->comments->isEmpty())
    <p class="text-center text-sm py-8" style="color:var(--text-2)">No comments yet. Be the first!</p>
  @endif

  {{-- Single comment input bar (dual-purpose: comment + reply) --}}
  @auth
    <div class="flex items-center gap-3 px-0 py-3 sticky bottom-0" style="background:var(--bg-card);border-top:1px solid var(--border)">
      @if(auth()->user()->profile?->avatar_url)
        <img src="{{ auth()->user()->profile->avatar_url }}"
             class="w-8 h-8 rounded-full object-cover flex-shrink-0" alt="">
      @else
        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
             style="background:var(--accent)">
          {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
        </div>
      @endif

      <div class="flex-1 flex items-center gap-2 px-4 py-2 rounded-full"
           style="background:var(--bg-input)">
        <input x-ref="commentInput"
               wire:model="commentBody"
               wire:keydown.enter.prevent="submitComment"
               type="text"
               placeholder="{{ $replyToName ? 'Replying to @'.strtolower(str_replace(' ', '', $replyToName)).'...' : 'Add a comment...' }}"
               class="flex-1 bg-transparent border-none outline-none text-sm"
               style="color:var(--text-1)">
        @if($replyToName)
          <button wire:click="cancelReply"
                  class="text-xs flex-shrink-0 transition"
                  style="color:var(--text-2)"
                  onmouseover="this.style.color='var(--text-1)'"
                  onmouseout="this.style.color='var(--text-2)'">Cancel</button>
        @endif
      </div>

      <button wire:click="submitComment"
              wire:loading.attr="disabled"
              wire:loading.class="opacity-50 cursor-not-allowed"
              class="px-4 py-2 rounded-full text-white text-sm font-semibold transition flex-shrink-0"
              style="background:var(--accent)"
              onmouseover="this.style.background='var(--accent-h)'"
              onmouseout="this.style.background='var(--accent)'">
        <span wire:loading.remove>Send</span>
        <span wire:loading>...</span>
      </button>
    </div>
    @error('commentBody') <p class="text-xs text-red-400 px-1 pb-1">{{ $message }}</p> @enderror
  @endauth
</div>
