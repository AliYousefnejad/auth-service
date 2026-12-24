<x-layout title="Enter your code">
    <form method="POST" action="{{ route('password.code.update') }}" class="flex flex-col gap-4">
        @csrf
        <x-code-input />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Save password</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('password.request') }}">Send a new code</x-link></p>
</x-layout>
