<x-layout title="Users" wide>
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-end gap-3">
        <div class="grow">
            <x-input label="Find by exact email" name="email" type="email" :value="$email" />
        </div>
        <x-button variant="secondary">Search</x-button>
    </form>

    <ul class="flex flex-col">
        @forelse ($users as $user)
            <li class="flex items-center justify-between gap-4 border-b border-neutral-200 py-3 dark:border-neutral-800">
                <a href="{{ route('admin.users.show', $user) }}" class="font-medium break-all underline underline-offset-4">{{ $user->email }}</a>
                <span class="text-sm text-neutral-600 dark:text-neutral-400">{{ $user->roles->pluck('name')->join(', ') ?: 'No roles' }}</span>
            </li>
        @empty
            <li class="text-sm text-neutral-600 dark:text-neutral-400">No users found.</li>
        @endforelse
    </ul>

    {{ $users->links() }}

    <p><a href="{{ route('dashboard') }}" class="font-medium underline underline-offset-4">Back to your account</a></p>
</x-layout>
