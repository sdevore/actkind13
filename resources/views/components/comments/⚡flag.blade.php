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

    public bool $showNames = true;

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
        // search act->flags for one made by the current user
        if (
            $this->comment->flags->some(function ($flag) {
                return $flag->user_id === auth()->id();
            })
        ) {
            $this->showFlagForm = false;
            Notification::make()->title('You have already flagged this comment')->warning()->send();

            return;
        }
        $this->showFlagForm = ! $this->showFlagForm;
    }
};
?>

<div {{ $attributes->merge(['class' => $classes]) }}>
    <span class="text-danger-600 flex items-center">
        <button wire:click="toggleFlagForm" class="btn btn-sm">
            <x-icon name="fas-flag" class="mr-2 h-4 w-4" />
        </button>
        {{ $comment->flags->count() > 0 ? $comment->flags->count() : '' }}
        @if ($showFlagForm)
            <div wire:transition>
                <form wire:submit="save">
                    <label for="flag-reason">Flag</label>
                    <input id="flag-reason" type="text" wire:model="reason" />

                    <x-controls.primary-button type="save">Flag Comment</x-controls.primary-button>
                </form>
            </div>
        @endif

        @if ($showNames)
            <span class="ml-2 flex items-center space-x-1">
                @foreach ($comment->flags as $flag)
                    <span class="flex items-center">
                        <flux:avatar
                            size="xs"
                            circle
                            :name="$flag->user->name"
                            :initials="$flag->user->initials()"
                            class="mr-1"
                        />
                        {{ $flag->user->name }}
                    </span>
                @endforeach
            </span>
        @endif
    </span>
</div>
