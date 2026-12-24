<x-layout title="Verify your email">
    <p class="text-sm">We sent a link to <strong class="break-all">{{ $email }}</strong>. Open it to finish.</p>

    <form method="POST" action="{{ route('verification.send') }}" class="flex flex-col gap-4">
        @csrf
        <x-button>Send the link again</x-button>
    </form>

    <p class="text-sm"><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
