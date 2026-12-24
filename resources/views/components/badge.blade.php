@props(['good' => false])

<span @class([
    'rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
    'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-300' => $good,
    'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-300' => ! $good,
])>{{ $slot }}</span>
