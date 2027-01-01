<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div class="grid auto-rows-min gap-4 md:grid-cols-2">
            <div class="relative aspect-square overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                @can('create', App\Models\Act::class)
                    <livewire:acts.create class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                @endcan
            </div>
            <div class="relative aspect-square overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                <div class="grid auto-rows-min gap-0 md:grid-cols-1">
                    <div class="relative aspect-2/1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                        <livewire:comments.recents class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div class="relative aspect-2/1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                        <livewire:appreciates.recents class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                    </div>
                </div>
            </div>
        </div>
        <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
            <livewire:acts.public-recents class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
        </div>
    </div>
</x-layouts::app>
