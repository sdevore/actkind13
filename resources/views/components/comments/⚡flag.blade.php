<?php

use App\Models\Comment;
use Filament\Notifications\Notification;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public Comment $comment;

    #[Validate('required|min:5|max:255')]
    public string $reason = '';

    public bool $showFlagForm = false;

    public string $classes = 'border-1 rounded border  p-4';

    public function save(): void
    {
        $this->authorize('flag', $this->comment);
        $this->validate();
        $this->comment->flag(auth()->user(), $this->reason);
        $this->showFlagForm = false;
    }

    public function toggleFlagForm(): void
    {
        if ($this->hasReported()) {
            $this->showFlagForm = false;
            Notification::make()->title('You have already flagged this comment')->warning()->send();

            return;
        }
        $this->showFlagForm = ! $this->showFlagForm;
    }

    /**
     * Reporters stay confidential, so the site only ever tells members about their own report.
     */
    public function hasReported(): bool
    {
        return $this->comment->flags()->where('user_id', auth()->id())->exists();
    }
};
?>

<div {{ $attributes->merge(['class' => $classes]) }}>
    <span class="text-danger-600 flex items-center">
        <button wire:click="toggleFlagForm" class="btn btn-sm">
            <x-icon name="fas-flag" class="mr-2 h-4 w-4" />
        </button>
        @if ($this->hasReported())
            <span class="ml-2 text-sm">Reported</span>
        @endif
        @if ($showFlagForm)
            <div wire:transition>
                <form wire:submit="save">
                    <label for="flag-reason">Flag</label>
                    <input id="flag-reason" type="text" wire:model="reason" />

                    <x-controls.primary-button type="save">Flag Comment</x-controls.primary-button>
                </form>
            </div>
        @endif
    </span>
</div>
