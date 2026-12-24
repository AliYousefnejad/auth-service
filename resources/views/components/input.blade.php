@props(['label', 'name', 'type' => 'text', 'hint' => null, 'value' => null])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-base focus:border-emerald-800 focus:outline-2 focus:outline-offset-2 focus:outline-emerald-800 aria-invalid:border-red-600 dark:border-stone-700 dark:bg-stone-900 dark:focus:border-emerald-400 dark:focus:outline-emerald-400') }}
    >
    @if ($hint)
        <p class="text-sm text-stone-600 dark:text-stone-400">{{ $hint }}</p>
    @endif
    <x-error :name="$name" />
</div>
