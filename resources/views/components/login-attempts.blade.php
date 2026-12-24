@props(['loginAttempts'])

<ul class="flex flex-col text-sm">
    @forelse ($loginAttempts as $loginAttempt)
        <li class="flex items-start justify-between gap-4 border-t border-stone-200 py-3 first:border-t-0 first:pt-0 last:pb-0 dark:border-stone-800">
            <div class="flex flex-col gap-1">
                <span class="flex flex-wrap items-center gap-2 font-medium">
                    {{ $loginAttempt->method->label() }}
                    <x-badge :good="$loginAttempt->status === App\Enums\LoginStatus::Succeeded">{{ $loginAttempt->status->label() }}</x-badge>
                </span>
                <time datetime="{{ $loginAttempt->created_at->toIso8601String() }}" class="text-stone-600 dark:text-stone-400">{{ $loginAttempt->created_at->diffForHumans() }}</time>
            </div>
            <span class="font-mono break-all text-stone-600 dark:text-stone-400" dir="ltr">{{ $loginAttempt->ip_address }}</span>
        </li>
    @empty
        <li class="text-stone-600 dark:text-stone-400">No logins yet.</li>
    @endforelse
</ul>
