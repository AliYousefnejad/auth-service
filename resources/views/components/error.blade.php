@props(['name'])

@error($name)
    <p id="{{ $name }}-error" role="alert" class="text-sm text-red-700 dark:text-red-400">{{ $message }}</p>
@enderror
