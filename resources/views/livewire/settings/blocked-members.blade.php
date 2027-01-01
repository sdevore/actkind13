<section class="w-full">
    <flux:heading class="sr-only" level="1">{{ __('Blocked members') }}</flux:heading>

    <x-settings.layout
        :heading="__('Blocked members')"
        :subheading="__('You do not see their acts or comments, and they cannot comment on or appreciate yours.')"
    >
        <ul class="my-6 space-y-3">
            @forelse ($this->members as $member)
                <li class="flex items-center justify-between" wire:key="blocked-{{ $member->id }}">
                    <flux:text>{{ $member->name }}</flux:text>
                    <flux:button
                        size="sm"
                        wire:click="unblock({{ $member->id }})"
                        data-test="unblock-{{ $member->id }}"
                    >
                        {{ __('Unblock') }}
                    </flux:button>
                </li>
            @empty
                <li><flux:text>{{ __('You have not blocked anyone.') }}</flux:text></li>
            @endforelse
        </ul>
    </x-settings.layout>
</section>
