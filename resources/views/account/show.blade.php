<x-layout title="Your account" wide>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p>Logged in as <strong class="break-all">{{ $user->email }}</strong></p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="secondary">Log out</x-button>
        </form>
    </div>

    <p><a href="{{ route('account.passkeys') }}" class="font-medium underline underline-offset-4">Set up fingerprint or face login</a></p>

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">Recent logins</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-neutral-300 dark:border-neutral-700">
                        <th class="py-2 pr-4 font-medium">Time</th>
                        <th class="py-2 pr-4 font-medium">Result</th>
                        <th class="py-2 pr-4 font-medium">Method</th>
                        <th class="py-2 font-medium">IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($loginAttempts as $loginAttempt)
                        <tr class="border-b border-neutral-200 dark:border-neutral-800">
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $loginAttempt->created_at->diffForHumans() }}</td>
                            <td class="py-2 pr-4">{{ $loginAttempt->status->label() }}</td>
                            <td class="py-2 pr-4">{{ $loginAttempt->method->label() }}</td>
                            <td class="py-2 font-mono">{{ $loginAttempt->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layout>
