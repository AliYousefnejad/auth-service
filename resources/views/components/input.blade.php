@props(['label', 'name', 'type' => 'text', 'hint' => null, 'value' => null])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->class('w-full rounded-lg border border-neutral-300 bg-white px-3 py-2.5 text-base focus:border-neutral-900 focus:outline-2 focus:outline-offset-2 focus:outline-neutral-900 aria-invalid:border-red-600 dark:border-neutral-700 dark:bg-neutral-900 dark:focus:border-neutral-100 dark:focus:outline-neutral-100') }}
    >
    @if ($hint)
        <p class="text-sm text-neutral-600 dark:text-neutral-400">{{ $hint }}</p>
    @endif
    <x-error :name="$name" />
</div>
