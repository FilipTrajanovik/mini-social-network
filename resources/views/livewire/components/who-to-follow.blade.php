<?php

use App\Domain\IdentityAndAccess\Actions\ToggleFollowAction;
use App\Domain\IdentityAndAccess\Models\Follow;
use App\Models\User;
use Livewire\Volt\Component;

new class extends Component {
    public array $followed = [];

    public function suggestions(): \Illuminate\Database\Eloquent\Collection
    {
        $followingIds = Follow::where('follower_id', auth()->id())->pluck('following_id');

        return User::where('id', '!=', auth()->id())
            ->whereNotIn('id', $followingIds)
            ->with('profile')
            ->inRandomOrder()
            ->limit(3)
            ->get();
    }

    public function follow(string $userId): void
    {
        $user = User::findOrFail($userId);
        app(ToggleFollowAction::class)->execute(auth()->user(), $user);
        $this->followed[] = $userId;
    }
}; ?>

<div>
  @php $suggestions = $this->suggestions(); @endphp

  @if($suggestions->isNotEmpty())
    <div class="space-y-3">
      @foreach($suggestions as $user)
        <div class="flex items-center gap-2.5" wire:key="wtf-{{ $user->id }}">
          @if($user->profile?->avatar_url)
            <img src="{{ $user->profile->avatar_url }}"
                 class="w-8 h-8 rounded-full object-cover flex-shrink-0" alt="">
          @else
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                 style="background:var(--accent)">
              {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
          @endif
          <div class="flex-1 min-w-0">
            <a href="{{ route('profile.show', $user) }}"
               class="text-xs font-semibold truncate block hover:underline"
               style="color:var(--text-1)">{{ $user->name }}</a>
            <span class="text-xs" style="color:var(--text-2)">&#64;{{ strtolower(str_replace(' ', '', $user->name)) }}</span>
          </div>
          @if(in_array($user->id, $followed))
            <span class="text-xs px-2 py-1 rounded-full flex-shrink-0 text-green-400"
                  style="background:rgba(74,222,128,0.1);border:1px solid rgba(74,222,128,0.3)">✓</span>
          @else
            <button wire:click="follow('{{ $user->id }}')"
                    class="text-xs font-semibold px-3 py-1 rounded-full transition flex-shrink-0 border"
                    style="color:var(--accent);border-color:var(--accent)"
                    onmouseover="this.style.background='var(--accent-bg)'"
                    onmouseout="this.style.background='transparent'">Follow</button>
          @endif
        </div>
      @endforeach
    </div>
  @else
    <p class="text-xs" style="color:var(--text-2)">You're following everyone!</p>
  @endif
</div>
