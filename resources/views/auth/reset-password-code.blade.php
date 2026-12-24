<x-layout title="Enter your code">
    <x-status />

    <form method="POST" action="{{ route('password.code.update') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="6-digit code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Save password</x-button>
    </form>

    <p class="text-sm"><a href="{{ route('password.request') }}" class="font-medium underline underline-offset-4">Send a new code</a></p>
</x-layout>
