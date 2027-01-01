<?php

use App\Concerns\ReportsContent;
use App\Enums\FlagReason;
use App\Models\Comment;
use Livewire\Component;

new class extends Component
{
    use ReportsContent;

    public Comment $comment;

    public string $classes = 'border-1 rounded border  p-4';

    protected function reportable(): Comment
    {
        return $this->comment;
    }
};
?>

<div {{ $attributes->merge(['class' => $classes]) }}>
    <div class="text-danger-600 flex items-center">
        <button
            type="button"
            wire:click="toggleFlagForm"
            class="btn btn-sm"
            aria-label="{{ __('Report this comment') }}"
        >
            <x-icon name="fas-flag" class="mr-2 h-4 w-4" />
        </button>
        @if ($this->hasReported)
            <span class="ml-2 text-sm">Reported</span>
        @endif
    </div>
    @if ($showFlagForm)
        <form wire:submit="save" wire:transition class="mt-2 space-y-3">
            <flux:select wire:model="category" :label="__('Why are you reporting this comment?')">
                <flux:select.option value="">{{ __('Choose a reason') }}</flux:select.option>
                @foreach (FlagReason::cases() as $flagReason)
                    <flux:select.option :value="$flagReason->value">{{ $flagReason->getLabel() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea wire:model="reason" :label="__('Details (optional)')" rows="3" />

            <x-controls.primary-button type="submit">Report Comment</x-controls.primary-button>
        </form>
    @endif
</div>
