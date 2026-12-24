<x-layout title="Create an account">
    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Name" name="name" autocomplete="name" required autofocus />
        <x-input label="Email" name="email" type="email" autocomplete="email" required />
        <x-input label="Phone (optional)" name="phone" type="tel" autocomplete="tel" hint="Include the country code, such as +491701234567." />
        <x-input label="Password" name="password" type="password" autocomplete="new-password" minlength="12" hint="At least 12 characters." required />
        <x-input label="Repeat password" name="password_confirmation" type="password" autocomplete="new-password" required />
        <x-recaptcha />
        <x-button>Create account</x-button>
    </form>

    <p class="text-sm">Already registered? <a href="{{ route('login') }}" class="font-medium underline underline-offset-4">Log in</a></p>
</x-layout>
