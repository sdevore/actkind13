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

    @if ($comments->isNotEmpty())
        <h5 class="text-md font-bold dark:text-slate-200">Comments</h5>
        @foreach ($comments as $comment)
            <div class="my-4 border border-neutral-200 bg-white p-4 shadow-sm sm:rounded-lg dark:border-neutral-700 dark:bg-gray-800/30 dark:text-slate-200">
                <div class="flex w-full justify-between space-x-0.5">
                    @auth()
                        <strong class="pr-1">{{ $comment->user->name }}</strong>
                    @endauth

                    <span class="text-sm text-slate-400">{{ $comment->created_at->diffForHumans() }}</span>
                </div>
                <x-moderation.hidden-notice :item="$comment" class="mt-2" />
                <div class="prose p-4"><x-user-markdown :markdown="$comment->body" /></div>
                <div class="mt-2 flex flex-wrap items-start justify-end gap-3">
                    @can('flag', $comment)
                        <div class="has-[form]:w-full">
                            <livewire:comments.flag :comment="$comment" :wire:key="'flag-comment-'.$comment->id" />
                        </div>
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
            </div>
        @endforeach
    @endif
</div>
