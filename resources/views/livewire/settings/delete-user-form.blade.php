<section class="mt-10 space-y-6">
    <div class="relative mb-5">
        <flux:heading>{{ __('Delete account') }}</flux:heading>
        <flux:subheading>{{ __('Delete your account and all of its resources') }}</flux:subheading>
    </div>

    @if (auth()->user()->hasModerationRecord())
        <flux:text>
            {{ __('This account cannot be deleted here because it has a moderation record. To ask for it to be deleted, email') }}
            <flux:link href="mailto:{{ config('moderation.appeal_email') }}">
                {{ config('moderation.appeal_email') }}
            </flux:link>
        </flux:text>
    @else
        <flux:modal.trigger name="confirm-user-deletion">
            <flux:button
                variant="danger"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            >
                {{ __('Delete account') }}
            </flux:button>
        </flux:modal.trigger>

        <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
            <form method="POST" wire:submit="deleteUser" class="space-y-6">
                <div>
                    <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

                    <flux:subheading>
                        {{ __('This cannot be undone. Choose what happens to what you have posted, then enter your password to confirm.') }}
                    </flux:subheading>
                </div>

                <flux:radio.group wire:model="posts" :label="__('Your acts, comments and appreciations')">
                    <flux:radio value="delete" :label="__('Delete them with my account')" />
                    <flux:radio value="keep" :label="__('Keep them, without my name')" />
                </flux:radio.group>

                <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

                <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                    <flux:modal.close>
                        <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                    </flux:modal.close>

                    <flux:button variant="danger" type="submit">{{ __('Delete account') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>
