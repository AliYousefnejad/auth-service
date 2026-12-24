<x-layout title="Two-factor login" wide>
    @if (session('recoveryCodes'))
        <x-card title="Save your recovery codes">
            <p class="text-sm">Each code works once if you lose your phone. We cannot show them again.</p>
            <ul class="grid grid-cols-2 gap-2 font-mono text-sm" dir="ltr">
                @foreach (session('recoveryCodes') as $recoveryCode)
                    <li>{{ $recoveryCode }}</li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card>
        @if ($isEnabled)
            <p class="flex items-center gap-2 text-sm"><x-badge good>On</x-badge> {{ $remainingRecoveryCodes }} recovery codes left</p>
            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('account.two-factor.recovery-codes') }}">
                    @csrf
                    <x-button variant="secondary">Create new recovery codes</x-button>
                </form>
                <form method="POST" action="{{ route('account.two-factor.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <x-button variant="secondary">Turn off</x-button>
                </form>
            </div>
        @elseif ($secret)
            <p class="text-sm">Scan this with an authenticator app, such as Google Authenticator. Then enter the code it shows.</p>
            <div role="img" aria-label="QR code for your authenticator app" class="w-fit rounded-lg bg-white p-2">{!! $qrCode !!}</div>
            <p class="text-sm">Or enter this key by hand: <code class="break-all" dir="ltr">{{ $secret }}</code></p>

            <form method="POST" action="{{ route('account.two-factor.confirm') }}" class="flex max-w-xs flex-col gap-4">
                @csrf
                <x-code-input />
                <x-button>Turn on</x-button>
            </form>
        @else
            <p class="text-sm">After your password, we also ask for a code from an app on your phone. A stolen password is then not enough. Fingerprint and face login skip this step, because they are already tied to your device.</p>
            <form method="POST" action="{{ route('account.two-factor.store') }}">
                @csrf
                <x-button>Set up</x-button>
            </form>
        @endif
    </x-card>

    <p class="text-sm"><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
