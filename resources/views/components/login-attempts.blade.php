@props(['loginAttempts'])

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
