<x-layout title="Log in with an SMS code">
    <form method="POST" action="{{ route('login.code.send') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Phone" name="phone" type="tel" autocomplete="tel" dir="ltr" placeholder="09121234567" hint="Use a number that you verified in your account." required autofocus />
        <x-recaptcha />
        <x-button>Send code</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('login') }}">Use your password</x-link></p>
</x-layout>
