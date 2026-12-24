<x-layout title="Log in">
    <x-status />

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

    <div data-passkey-login hidden class="flex flex-col gap-2">
        <x-button type="button" variant="secondary">Use fingerprint or face</x-button>
        <p data-passkey-error role="alert" class="text-sm text-red-700 dark:text-red-400"></p>
    </div>

    @foreach (App\Enums\SocialProvider::configured() as $provider)
        <a href="{{ route('social.redirect', $provider) }}" class="rounded-lg border border-neutral-300 px-4 py-2.5 text-center text-sm font-medium hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current dark:border-neutral-700 dark:hover:bg-neutral-800">Continue with {{ $provider->label() }}</a>
    @endforeach

    <p class="text-sm"><a href="{{ route('password.request') }}" class="font-medium underline underline-offset-4">Forgot your password?</a></p>
    <p class="text-sm">New here? <a href="{{ route('register') }}" class="font-medium underline underline-offset-4">Create an account</a></p>
</x-layout>
