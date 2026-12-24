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
    <body class="min-h-screen bg-neutral-50 text-neutral-900 antialiased dark:bg-neutral-950 dark:text-neutral-100">
        <main @class(['mx-auto flex min-h-screen w-full flex-col justify-center gap-6 px-4 py-10', 'max-w-2xl' => $wide, 'max-w-sm' => ! $wide])>
            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            {{ $slot }}
        </main>
    </body>
</html>
