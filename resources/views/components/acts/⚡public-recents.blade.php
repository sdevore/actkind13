<?php

use App\Models\Act;
use Livewire\Component;

new class extends Component
{
    public $acts;

    public $showNames = false;

    public function mount()
    {
        if (auth()->check()) {
            $this->showNames = true;
            $this->acts = Act::with(['user'])
                ->visibleTo(auth()->user())
                ->where('user_id', '!=', auth()->id())
                ->newestFirst()
                ->take(10)
                ->get();
        } else {
            $this->acts = Act::visibleTo(null)->withEngagementCounts()->newestFirst()->take(10)->get();
        }
    }
};
?>

<div>
    <x-acts.acts :acts="$acts" :show-names="$showNames" />
</div>
