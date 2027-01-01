<?php

use App\Models\Act;
use App\Models\Comment;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public Act $act;

    #[Validate('required|min:5|max:255')]
    public string $body = '';

    public string $classes = 'mt-4 mb-4';

    public bool $showForm = false;

    public function mount(): void {}

    public function save(): void
    {
        $this->authorize('comment', $this->act);
        $comment = $this->act->comment(Auth::user(), $this->body);

        session()->flash('status', 'Post successfully updated.');
        $this->dispatch('saved', ['comment_id' => $comment->id]);
        $this->body = '';
        $this->showForm = false;
    }

    public function toggleForm(): void
    {
        $this->showForm = ! $this->showForm;
    }
};
?>

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{-- The best athlete wants his opponent at his best. --}}
    @if (! $showForm)
        <div wire:transition>
            <x-controls.primary-button wire:click="toggleForm" class="">Add Comment</x-controls.primary-button>
        </div>
    @endif

    @if ($showForm)
        <div wire:transition>
            <form wire:submit="save" class="space-y-3 rounded border border-neutral-200 p-4 dark:border-neutral-700">
                <flux:textarea wire:model="body" :label="__('Comment')" rows="4" />

                <x-controls.primary-button type="save">Save</x-controls.primary-button>
            </form>
        </div>
    @endif
</div>
