<?php

namespace App\Domain\Engagement\Actions;

use App\Domain\Engagement\Enums\ReactionType;
use App\Domain\Engagement\Models\Reaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ToggleReactionAction
{
    /**
     * Toggle a reaction on any reactable model (Post or Comment).
     *
     * - No existing reaction → create with given type
     * - Same type exists → delete (toggle off)
     * - Different type exists → update to new type
     *
     * @return array<string, int> Reaction counts grouped by type value
     */
    public function execute(User $user, Model $reactable, ReactionType $type): array
    {
        $existing = Reaction::where('user_id', $user->id)
            ->where('reactable_type', $reactable->getMorphClass())
            ->where('reactable_id', $reactable->getKey())
            ->first();

        if ($existing === null) {
            Reaction::create([
                'user_id' => $user->id,
                'reactable_type' => $reactable->getMorphClass(),
                'reactable_id' => $reactable->getKey(),
                'type' => $type,
            ]);
        } elseif ($existing->type === $type) {
            $existing->delete();
        } else {
            $existing->update(['type' => $type]);
        }

        return $this->reactionCounts($reactable);
    }

    /**
     * @return array<string, int>
     */
    private function reactionCounts(Model $reactable): array
    {
        return Reaction::where('reactable_type', $reactable->getMorphClass())
            ->where('reactable_id', $reactable->getKey())
            ->get()
            ->groupBy(fn (Reaction $r): string => $r->type->value)
            ->map(fn ($group): int => $group->count())
            ->toArray();
    }
}
