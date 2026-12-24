<x-layout title="Confirm your password">
    <p class="text-sm text-neutral-600 dark:text-neutral-400">Enter your password again before changing security settings.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required autofocus />
        <x-button>Confirm</x-button>
    </form>
</x-layout>
