@if ($message = auth()->user()?->restrictionMessage())
    <div
        role="status"
        {{ $attributes->merge(['class' => 'rounded border border-amber-500 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200']) }}
    >
        {{ $message }}
    </div>
@endif
