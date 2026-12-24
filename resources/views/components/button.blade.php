@props(['variant' => 'primary', 'type' => 'submit'])

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'cursor-pointer rounded-lg px-4 py-2.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current disabled:cursor-not-allowed disabled:opacity-50',
        'bg-emerald-800 text-white hover:bg-emerald-900 dark:bg-emerald-500 dark:text-emerald-950 dark:hover:bg-emerald-400' => $variant === 'primary',
        'border border-stone-300 hover:bg-stone-100 dark:border-stone-700 dark:hover:bg-stone-800' => $variant === 'secondary',
    ]) }}
>
    {{ $slot }}
</button>
