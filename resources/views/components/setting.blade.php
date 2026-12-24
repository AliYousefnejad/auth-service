@props(['label', 'badge' => null, 'good' => false, 'href' => null, 'action' => null])

<div class="flex items-center justify-between gap-4 border-t border-stone-200 pt-4 first-of-type:border-t-0 first-of-type:pt-0 dark:border-stone-800">
    <div class="flex min-w-0 flex-col gap-0.5">
        <p class="flex flex-wrap items-center gap-2 text-sm font-medium">
            {{ $label }}
            @if ($badge)
                <x-badge :good="$good">{{ $badge }}</x-badge>
            @endif
        </p>
        <div class="text-sm break-words text-stone-600 dark:text-stone-400">{{ $slot }}</div>
    </div>
    @if ($href)
        <a href="{{ $href }}" aria-label="{{ $action }}: {{ $label }}" class="shrink-0 text-sm font-medium text-emerald-800 underline underline-offset-4 dark:text-emerald-400">{{ $action }}</a>
    @endif
</div>
