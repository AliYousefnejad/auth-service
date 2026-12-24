<x-layout title="Forgot your password?">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Email or phone" name="login" autocomplete="username" hint="We send a link by email or a code by SMS." required autofocus />
        <x-recaptcha />
        <x-button>Continue</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('login') }}">Back to login</x-link></p>
</x-layout>
