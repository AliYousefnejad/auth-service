<x-layout title="Fingerprint and face login" wide>
    <p class="text-sm text-neutral-600 dark:text-neutral-400">Your fingerprint or face never leaves your device. We only store a public key.</p>

    <form data-passkey-register class="flex flex-col gap-4">
        <x-input label="Device name" name="name" placeholder="My phone" maxlength="255" required />
        <x-button>Add this device</x-button>
        <p data-passkey-error role="alert" class="text-sm text-red-700 dark:text-red-400"></p>
    </form>

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">Your devices</h2>
        <ul class="flex flex-col">
            @forelse ($passkeys as $passkey)
                <li class="flex items-center justify-between gap-4 border-b border-neutral-200 py-3 dark:border-neutral-800">
                    <div>
                        <p class="font-medium break-all">{{ $passkey->name }}</p>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400">Last used: {{ $passkey->last_used_at?->diffForHumans() ?? 'never' }}</p>
                    </div>
                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                        @csrf
                        @method('DELETE')
                        <x-button variant="secondary" aria-label="Remove {{ $passkey->name }}">Remove</x-button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-neutral-600 dark:text-neutral-400">No devices yet.</li>
            @endforelse
        </ul>
    </section>

    <p><a href="{{ route('dashboard') }}" class="font-medium underline underline-offset-4">Back to your account</a></p>
</x-layout>
