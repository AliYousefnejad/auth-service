<x-layout title="Two-factor login">
    <p class="text-sm text-stone-600 dark:text-stone-400">Enter the code from your authenticator app. If you lost your phone, enter a recovery code.</p>

    <form method="POST" action="{{ route('login.two-factor.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Code" name="code" autocomplete="one-time-code" maxlength="20" dir="ltr" required autofocus />
        <x-button>Log in</x-button>
    </form>
</x-layout>
