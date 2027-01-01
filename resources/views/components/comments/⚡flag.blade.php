<?php

use App\Concerns\ReportsContent;
use App\Enums\FlagReason;
use App\Models\Comment;
use Livewire\Component;

new class extends Component
{
    use ReportsContent;

    public Comment $comment;

    public string $classes = '';

    protected function reportable(): Comment
    {
        return $this->comment;
    }
};
?>

<div {{ $attributes->merge(['class' => $classes]) }}>
    <flux:button
        size="sm"
        wire:click="toggleFlagForm"
        :aria-label="$this->hasReported ? __('Reported') : __('Report this comment')"
    >
        <span class="flex items-center gap-1.5 text-orange-600 dark:text-orange-400">
            <flux:icon.flag variant="micro" />
            {{ $this->hasReported ? __('Reported') : __('Report') }}
        </span>
    </flux:button>
    @if ($showFlagForm)
        <form wire:submit="save" wire:transition class="mt-2 space-y-3 rounded border p-4">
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
