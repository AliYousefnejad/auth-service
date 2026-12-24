<header class="border-b border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
    <nav aria-label="Main" class="mx-auto flex w-full max-w-3xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3 text-sm">
        <span class="font-semibold text-emerald-800 dark:text-emerald-400">{{ config('app.name') }}</span>
        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard', 'account.*')) aria-current="page" @endif class="aria-[current=page]:font-semibold hover:underline">Account</a>
        @can(App\Enums\Permission::ViewUsers)
            <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif class="aria-[current=page]:font-semibold hover:underline">Users</a>
        @endcan
        <form method="POST" action="{{ route('logout') }}" class="ml-auto">
            @csrf
            <button type="submit" class="cursor-pointer hover:underline">Log out</button>
        </form>
    </nav>
</header>
