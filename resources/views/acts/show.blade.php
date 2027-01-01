<x-layouts::app :title="$act->title">
    <h2 class="mt-4 flex w-full justify-around pb-2 text-xl leading-tight font-semibold text-gray-800 dark:text-gray-200/80">
        <a
            class="dark:text-slate-200/80 dark:hover:text-gray-700"
            href="{{ route('acts.index') }}"
        >{{ __('Act of Kindness') }}</a>
        <span> {{ $act->title }} </span>
    </h2>

    <div class="py-4">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="flex items-center justify-between py-2 dark:text-slate-200">
                <span class="flex">
                    <x-icon class="h-6 px-2" name="{{ $act->type->getIcon() }}" />
                    {!! $act->type->getBadge() !!}
                </span>
                @auth()
                    <span>
                        By:
                        <strong>{{ $act->user->name }}</strong>
                    </span>
                @endauth

                <span class="flex items-center">
                    <x-icon class="h-4 pr-2" name="fas-calendar-day" />
                    {{ $act->created_at->diffForHumans() }}
                </span>
            </div>
            <x-moderation.hidden-notice :item="$act" class="mb-3" />
            <div class="bg-white text-slate-800 shadow-lg sm:rounded-lg dark:bg-gray-800/30 dark:text-slate-200">
                <div class="prose p-6 dark:text-slate-200"><x-user-markdown :markdown="$act->description" /></div>
            </div>
            <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    @auth()
                        <livewire:acts.appreciate :act="$act" :show-names="true" />
                    @endauth

                    @guest()
                        @if ($act->appreciates->count() > 0)
                            <span class="{{ $act->type->getTextColor() }} flex items-center">
                                <x-icon name="fas-hand-heart" class="mr-2 h-4 w-4" />
                                {{ $act->appreciates->count() }}
                            </span>
                        @endif
                    @endguest
                </div>
                <div class="ml-auto flex flex-wrap items-start justify-end gap-3 has-[form]:w-full">
                    @can('flag', $act)
                        <div class="has-[form]:w-full">
                            <livewire:acts.flag :act="$act" />
                        </div>
                    @endcan

                    @auth
                        @can('block', $act->user)
                            <livewire:members.block :member="$act->user" :return-to="route('acts.index')" />
                        @endcan
                    @endauth
                </div>
            </div>

            @auth
                <div>
                    <livewire:comments.comment-list :act="$act" />
                </div>
            @endauth
        </div>
    </div>
</x-layouts::app>
