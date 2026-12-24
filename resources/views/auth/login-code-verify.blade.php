<x-layout title="Enter your code">
    <form method="POST" action="{{ route('login.code.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-code-input />
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="size-4">
            Remember me
        </label>
        <x-button>Log in</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('login.code') }}">Send a new code</x-link></p>
</x-layout>
