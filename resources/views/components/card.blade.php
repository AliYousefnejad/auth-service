@props(['title' => null])

<section {{ $attributes->class('flex flex-col gap-4 rounded-xl border border-stone-200 bg-white p-5 sm:p-6 dark:border-stone-800 dark:bg-stone-900') }}>
    @if ($title)
        <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
