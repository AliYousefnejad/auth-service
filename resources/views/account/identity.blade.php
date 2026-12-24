<x-layout title="Verify your identity">
    @if ($user->national_code_verified_at)
        <p class="text-sm">Your national code was confirmed on {{ $user->national_code_verified_at->toDateString() }}.</p>
    @elseif ($user->phone_verified_at === null)
        <p class="text-sm">Verify your phone number first. We check that it belongs to you.</p>
        <p class="text-sm"><x-link href="{{ route('account.phone') }}">Verify your phone</x-link></p>
    @else
        <p class="text-sm text-stone-600 dark:text-stone-400">We ask Shahkar whether <span dir="ltr">{{ $user->phone }}</span> is registered to your national code. The code is stored encrypted.</p>

        <form method="POST" action="{{ route('account.identity.store') }}" class="flex flex-col gap-4">
            @csrf
            <x-input label="National code" name="national_code" inputmode="numeric" maxlength="10" autocomplete="off" dir="ltr" required autofocus />
            <x-button>Verify</x-button>
        </form>
    @endif

    <p class="text-sm"><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
