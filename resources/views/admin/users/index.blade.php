<x-layout title="Users" wide>
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-end gap-3">
        <div class="grow">
            <x-input label="Find by exact email" name="email" type="email" :value="$email" />
        </div>
        <x-button variant="secondary">Search</x-button>
    </form>

    <ul class="flex flex-col">
        @forelse ($users as $user)
            <li class="flex items-center justify-between gap-4 border-b border-stone-200 py-3 dark:border-stone-800">
                <a href="{{ route('admin.users.show', $user) }}" class="font-medium break-all underline underline-offset-4">{{ $user->email }}</a>
                <span class="text-sm text-stone-600 dark:text-stone-400">{{ $user->roles->pluck('name')->join(', ') ?: 'No roles' }}</span>
            </li>
        @empty
            <li class="text-sm text-stone-600 dark:text-stone-400">No users found.</li>
        @endforelse
    </ul>

    {{ $users->links() }}

    <p><x-link href="{{ route('dashboard') }}">Back to your account</x-link></p>
</x-layout>
