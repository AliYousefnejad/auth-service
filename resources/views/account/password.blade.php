<x-layout title="Change your password">
    <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')
        <x-input label="Current password" name="current_password" type="password" autocomplete="current-password" required autofocus />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Save password</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
