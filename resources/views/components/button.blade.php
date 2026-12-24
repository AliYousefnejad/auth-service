@props(['variant' => 'primary', 'type' => 'submit'])

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'cursor-pointer rounded-lg px-4 py-2.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current disabled:cursor-not-allowed disabled:opacity-50',
        'bg-neutral-900 text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-300' => $variant === 'primary',
        'border border-neutral-300 hover:bg-neutral-100 dark:border-neutral-700 dark:hover:bg-neutral-800' => $variant === 'secondary',
    ]) }}
>
    {{ $slot }}
</button>
