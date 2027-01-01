<?php

use App\Models\Act;
use App\Models\Appreciate;
use Livewire\Component;

new class extends Component
{
    public Act $act;

    public bool $showNames = false;

    public function appreciate(): void
    {
        $this->authorize('create', [Appreciate::class, $this->act]);

        $this->act->appreciate(auth()->user());

        $this->act->refresh();
    }
};
?>

<div>
    <div class="flex flex-wrap items-center gap-2">
        @can('create', [App\Models\Appreciate::class, $act])
            <flux:button size="sm" wire:click="appreciate">
                <span class="{{ $act->type->getTextColor() }} flex items-center gap-1.5">
                    <x-icon name="fas-hand-heart" class="h-4 w-4" />
                    {{ $act->appreciates->contains('user_id', auth()->id()) ? __('Appreciated') : __('Appreciate') }}
                </span>
            </flux:button>
        @else
            <x-icon name="fas-hand-heart" class="{{ $act->type->getTextColor() }} h-4 w-4" />
        @endcan
        <span class="{{ $act->type->getTextColor() }}">
            {{ $act->appreciates->count() > 0 ? $act->appreciates->count() : '' }}
        </span>
        @if ($showNames)
            <span class="ml-2 flex items-center space-x-1 divide-x divide-solid divide-gray-300">
                @foreach ($act->appreciates as $appreciate)
                    <span class="flex-auto items-center px-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ $appreciate->user->name }}
                    </span>
                @endforeach
            </span>
        @endif
    </div>
</div>
