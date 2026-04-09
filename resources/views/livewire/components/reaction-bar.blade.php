<?php

use App\Domain\Content\Models\Post;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public Post $post;

    public function toggleReaction(string $type): void
    {
        if (!Auth::check()) return;

        $existing = $this->post->reactions()
            ->where('user_id', Auth::id())
            ->first();

        if ($existing) {
            if ($existing->type->value === $type) {
                $existing->delete();
            } else {
                $existing->update(['type' => $type]);
            }
        } else {
            $this->post->reactions()->create([
                'user_id' => Auth::id(),
                'type'    => $type,
            ]);
        }

        $this->post = $this->post->fresh(['reactions']);
    }

    public function getReactionCounts(): array
    {
        return $this->post->reactions
            ->groupBy(fn($r) => $r->type->value)
            ->map(fn($group) => $group->count())
            ->toArray();
    }

    public function getUserReaction(): ?string
    {
        if (!Auth::check()) return null;
        $r = $this->post->reactions->firstWhere('user_id', Auth::id());
        return $r ? $r->type->value : null;
    }
}; ?>

<div>
    @php
        $counts = $this->getReactionCounts();
        $mine   = $this->getUserReaction();
        $emojis = ['love' => '❤️', 'like' => '👍', 'laugh' => '😂', 'wow' => '😮', 'sad' => '😢', 'angry' => '😡'];
    @endphp

    <div class="flex items-center gap-1 flex-wrap">
        @foreach($emojis as $key => $emoji)
            <button
                wire:click="toggleReaction('{{ $key }}')"
                class="flex items-center gap-1 px-2 py-1 rounded-full text-sm transition-all
                    {{ $mine === $key
                        ? 'bg-purple-600 text-white'
                        : 'bg-[#273340] text-[#8b98a5] hover:bg-[#22303c]' }}"
            >
                <span>{{ $emoji }}</span>
                @if(!empty($counts[$key]))
                    <span>{{ $counts[$key] }}</span>
                @endif
            </button>
        @endforeach
    </div>
</div>
