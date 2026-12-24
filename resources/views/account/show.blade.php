<x-layout title="Your account" wide>
    @unless ($user->hasVerifiedEmail())
        <p class="rounded-lg bg-amber-100 px-3 py-2.5 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
            Your email address is not verified yet. <x-link href="{{ route('verification.notice') }}">Verify it</x-link>
        </p>
    @endunless

    <x-card title="Profile">
        <x-setting label="Name">{{ $user->name }}</x-setting>
        <x-setting label="Email" :badge="$user->hasVerifiedEmail() ? 'Verified' : 'Not verified'" :good="$user->hasVerifiedEmail()">{{ $user->email }}</x-setting>
        <x-setting
            label="Phone"
            :badge="$user->phone_verified_at ? 'Verified' : 'Not verified'"
            :good="$user->phone_verified_at !== null"
            :href="route('account.phone')"
            :action="$user->phone ? 'Change' : 'Add'"
        ><span dir="ltr">{{ $user->phone ?? 'No phone number' }}</span></x-setting>
        <x-setting
            label="Identity (KYC)"
            :badge="'Level '.$user->kyc_level->value"
            :good="$user->kyc_level !== App\Enums\KycLevel::Unverified"
            :href="$user->national_code_verified_at ? null : route('account.identity')"
            action="Verify"
        >{{ $user->kyc_level->label() }}</x-setting>
    </x-card>

    <x-card title="Security">
        <x-setting label="Password" :href="route('account.password')" action="Change">Changing it logs out your other devices.</x-setting>
        <x-setting
            label="Two-factor login"
            :badge="$user->hasTwoFactorEnabled() ? 'On' : 'Off'"
            :good="$user->hasTwoFactorEnabled()"
            :href="route('account.two-factor')"
            action="Manage"
        >Asks for a code from an app after your password.</x-setting>
        <x-setting
            label="Fingerprint and face login"
            :badge="$passkeyCount > 0 ? trans_choice(':count device|:count devices', $passkeyCount) : 'Off'"
            :good="$passkeyCount > 0"
            :href="route('account.passkeys')"
            action="Manage"
        >Log in without a password.</x-setting>

        @foreach (App\Enums\SocialProvider::configured() as $provider)
            @if ($connectedProviders->contains($provider))
                <x-setting :label="$provider->label()" badge="Connected" good>
                    <form method="POST" action="{{ route('social.destroy', $provider) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cursor-pointer underline underline-offset-4">Disconnect {{ $provider->label() }}</button>
                    </form>
                </x-setting>
            @else
                <x-setting :label="$provider->label()" :href="route('social.connect', $provider)" action="Connect">Not connected</x-setting>
            @endif
        @endforeach
        <x-error name="social" />
    </x-card>

    <x-card title="Recent logins">
        <x-login-attempts :login-attempts="$loginAttempts" />
    </x-card>
</x-layout>
