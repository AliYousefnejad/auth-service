@props(['title', 'wide' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }} - {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="min-h-screen bg-stone-100 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
        @if ($wide)
            <x-navigation />
            <main class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:py-12">
                <h1 class="text-2xl font-semibold break-words">{{ $title }}</h1>
                <x-status />
                {{ $slot }}
            </main>
        @else
            <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center gap-6 px-4 py-10">
                <a href="{{ url('/') }}" class="self-center text-sm font-semibold text-emerald-800 dark:text-emerald-400">{{ config('app.name') }}</a>
                <x-card>
                    <h1 class="text-xl font-semibold">{{ $title }}</h1>
                    <x-status />
                    {{ $slot }}
                </x-card>
            </main>
        @endif
    </body>
</html>
