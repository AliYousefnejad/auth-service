<x-layout title="Fingerprint and face login" wide>
    <p class="text-sm text-stone-600 dark:text-stone-400">Your fingerprint or face never leaves your device. We only store a public key.</p>

    <form data-passkey-register class="flex flex-col gap-4">
        <x-input label="Device name" name="name" placeholder="My phone" maxlength="255" required />
        <x-button>Add this device</x-button>
        <p data-passkey-error role="alert" class="text-sm text-red-700 dark:text-red-400"></p>
    </form>

    <x-card title="Your devices">
        <ul class="flex flex-col">
            @forelse ($passkeys as $passkey)
                <li class="flex items-center justify-between gap-4 border-b border-stone-200 py-3 dark:border-stone-800">
                    <div>
                        <p class="font-medium break-all">{{ $passkey->name }}</p>
                        <p class="text-sm text-stone-600 dark:text-stone-400">Last used: {{ $passkey->last_used_at?->diffForHumans() ?? 'never' }}</p>
                    </div>
                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                        @csrf
                        @method('DELETE')
                        <x-button variant="secondary" aria-label="Remove {{ $passkey->name }}">Remove</x-button>
                    </form>
                </li>
            @empty
                <li class="text-sm text-stone-600 dark:text-stone-400">No devices yet.</li>
            @endforelse
        </ul>
    </x-card>

    <p><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
