@props(['item'])

@if ($item->isHidden())
    <div
        role="status"
        {{ $attributes->merge(['class' => 'rounded border border-amber-500 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200']) }}
    >
        @if (auth()->id() === $item->user_id)
            <strong>{{ __('Only you can see this.') }}</strong>
            {{ $item->hidden_reason }}
            {{ __('If you think this is a mistake, email') }}
            <a class="underline" href="mailto:community@ActKind.online">community@ActKind.online</a
            >.
        @else
            <strong>{{ __('Hidden from members.') }}</strong>
            {{ $item->hidden_reason }}
        @endif
    </div>
@endif
