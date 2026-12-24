<x-layout title="Your account" wide>
    <x-status />

    <div class="flex flex-wrap items-center justify-between gap-4">
        <p>Logged in as <strong class="break-all">{{ $user->email }}</strong></p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="secondary">Log out</x-button>
        </form>
    </div>

    <p><a href="{{ route('account.passkeys') }}" class="font-medium underline underline-offset-4">Set up fingerprint or face login</a></p>
    <p><a href="{{ route('account.password') }}" class="font-medium underline underline-offset-4">Change your password</a></p>

    @foreach (App\Enums\SocialProvider::configured() as $provider)
        @if ($connectedProviders->contains($provider))
            <form method="POST" action="{{ route('social.destroy', $provider) }}">
                @csrf
                @method('DELETE')
                <x-button variant="secondary">Disconnect {{ $provider->label() }}</x-button>
            </form>
        @else
            <p><a href="{{ route('social.connect', $provider) }}" class="font-medium underline underline-offset-4">Connect {{ $provider->label() }}</a></p>
        @endif
    @endforeach
    <x-error name="social" />

    @can(App\Enums\Permission::ViewUsers)
        <p><a href="{{ route('admin.users.index') }}" class="font-medium underline underline-offset-4">Manage users</a></p>
    @endcan

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">Recent logins</h2>
        <x-login-attempts :login-attempts="$loginAttempts" />
    </section>
</x-layout>
