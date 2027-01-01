<?php

use App\Models\User;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    public User $member;

    /**
     * Where to go afterwards: the page being read no longer shows what this member posted.
     */
    #[Locked]
    public string $returnTo;

    public function block(): void
    {
        $this->authorize('block', $this->member);

        auth()->user()->block($this->member);

        $this->redirect($this->returnTo, navigate: true);
    }
};
?>

<div>
    <flux:button
        size="sm"
        wire:click="block"
        wire:confirm="{{ __('Block :name? You will stop seeing what they post. You can undo this in Settings.', ['name' => $member->name]) }}"
    >
        <span class="flex items-center gap-1.5 text-orange-600 dark:text-orange-400">
            <flux:icon.no-symbol variant="micro" />
            {{ __('Block :name', ['name' => $member->name]) }}
        </span>
    </flux:button>
</div>
