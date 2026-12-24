<x-layout title="Change your password">
    <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')
        <x-input label="Current password" name="current_password" type="password" autocomplete="current-password" required autofocus />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Save password</x-button>
    </form>

    <p class="text-sm"><a href="{{ route('dashboard') }}" class="font-medium underline underline-offset-4">Back to your account</a></p>
</x-layout>
