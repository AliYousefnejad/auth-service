<x-layout title="Log in">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-input label="Email or phone" name="login" autocomplete="username" required autofocus />
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required />
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="size-4" @checked(old('remember'))>
            Remember me
        </label>
        <x-recaptcha />
        <x-button>Log in</x-button>
    </form>

    <a href="{{ route('login.code') }}" class="rounded-lg border border-stone-300 px-4 py-2.5 text-center text-sm font-medium hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current dark:border-stone-700 dark:hover:bg-stone-800">Log in with an SMS code</a>

    <div data-passkey-login hidden class="flex flex-col gap-2">
        <x-button type="button" variant="secondary">Use fingerprint or face</x-button>
        <p data-passkey-error role="alert" class="text-sm text-red-700 dark:text-red-400"></p>
    </div>

    @foreach (App\Enums\SocialProvider::configured() as $provider)
        <a href="{{ route('social.redirect', $provider) }}" class="rounded-lg border border-stone-300 px-4 py-2.5 text-center text-sm font-medium hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current dark:border-stone-700 dark:hover:bg-stone-800">Continue with {{ $provider->label() }}</a>
    @endforeach

    <p class="text-sm"><x-link href="{{ route('password.request') }}">Forgot your password?</x-link></p>
    <p class="text-sm">New here? <x-link href="{{ route('register') }}">Create an account</x-link></p>
</x-layout>
