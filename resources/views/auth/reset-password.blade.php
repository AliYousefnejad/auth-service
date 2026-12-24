<x-layout title="Choose a new password">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input label="Email" name="email" type="email" :value="$email" autocomplete="username" required />
        <x-input label="New password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat new password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-button>Save password</x-button>
    </form>
</x-layout>
