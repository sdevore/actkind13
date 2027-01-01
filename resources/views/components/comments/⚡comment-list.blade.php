<?php

use App\Models\Act;
use App\Models\Comment;
use Livewire\Component;

new class extends Component
{
    public $comments;

    public $highlightedComment;

    public Act $act;

    public function mount(Act $act)
    {
        $this->act = $act;
        $this->updateComments();
    }

    public function updateComments($commentId = null)
    {
        $this->comments = $this->act
            ->comments()
            ->visibleTo(auth()->user())
            ->orderBy('created_at', 'desc')
            ->with(['user'])
            ->get();
        if ($commentId) {
            $this->highlightedComment = Comment::find($commentId)->with(['user']);
        }
    }
};
?>

<div>
    @can('comment', $act)
        <livewire:acts.add-comment :act="$act" @saved="updateComments" />
    @endcan

    <h5 class="text-md font-bold dark:text-slate-200">Comments</h5>
    @forelse ($comments as $comment)
        <div class="my-4 bg-white p-4 shadow-sm sm:rounded-lg dark:bg-gray-800/30 dark:text-slate-200">
            <div class="flex w-full justify-between space-x-0.5">
                @auth()
                    <strong class="pr-1">{{ $comment->user->name }}</strong>
                @endauth

                <span class="text-sm text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
            </div>
            <x-moderation.hidden-notice :item="$comment" class="mt-2" />
            <div class="prose p-4"><x-user-markdown :markdown="$comment->body" /></div>
            @can('flag', $comment)
                <livewire:comments.flag :comment="$comment" :wire:key="'flag-comment-'.$comment->id" />
            @endcan
            @auth
                @can('block', $comment->user)
                    <livewire:members.block
                        :member="$comment->user"
                        :return-to="route('acts.show', $act)"
                        :wire:key="'block-'.$comment->id"
                    />
                @endcan
            @endauth
        </div>
    @empty
        <div class="my-4 bg-white p-4 shadow-sm sm:rounded-lg dark:bg-gray-800/30 dark:text-slate-200">
            <p>No comments yet.</p>
        </div>
    @endforelse
</div>
