<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Blocked members')]
class BlockedMembers extends Component
{
    /** @return Collection<int, User> */
    #[Computed]
    public function members(): Collection
    {
        return auth()->user()->blockedMembers()->orderBy('name')->get();
    }

    public function unblock(int $memberId): void
    {
        auth()->user()->unblock(User::findOrFail($memberId));

        unset($this->members);
    }

    public function render(): View
    {
        return view('livewire.settings.blocked-members');
    }
}
