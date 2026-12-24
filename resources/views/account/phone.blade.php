<x-layout title="Phone number">
    @if ($pendingPhone)
        <p class="text-sm">Enter the code we sent to <strong dir="ltr">{{ $pendingPhone }}</strong>.</p>

        <form method="POST" action="{{ route('account.phone.verify') }}" class="flex flex-col gap-4">
            @csrf
            <x-code-input />
            <x-button>Verify</x-button>
        </form>
        <x-error name="phone" />

        <form method="POST" action="{{ route('account.phone.cancel') }}">
            @csrf
            @method('DELETE')
            <x-button variant="secondary">Use another number or get a new code</x-button>
        </form>
    @else
        <p class="text-sm text-stone-600 dark:text-stone-400">You can log in and reset your password with a verified number.</p>

        @if ($user->national_code_verified_at)
            <p class="text-sm text-amber-800 dark:text-amber-300">A new number resets your identity level, because it must be checked again.</p>
        @endif

        <form method="POST" action="{{ route('account.phone.store') }}" class="flex flex-col gap-4">
            @csrf
            <x-input label="Phone" name="phone" type="tel" autocomplete="tel" dir="ltr" placeholder="09121234567" required autofocus />
            <x-button>Send code</x-button>
        </form>
    @endif

    <p class="text-sm"><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
