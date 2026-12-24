<x-layout :title="$user->name" wide>
    <p class="break-all">{{ $user->email }} @if ($user->phone) / {{ $user->phone }} @endif</p>

    <x-status />

    @if ($user->isBlocked())
        <p class="text-sm text-red-700 dark:text-red-400">Blocked {{ $user->blocked_at->diffForHumans() }}</p>
    @endif

    @can('block', $user)
        <form method="POST" action="{{ $user->isBlocked() ? route('admin.users.unblock', $user) : route('admin.users.block', $user) }}">
            @csrf
            @if ($user->isBlocked())
                @method('DELETE')
            @endif
            <x-button variant="secondary">{{ $user->isBlocked() ? 'Unblock user' : 'Block user' }}</x-button>
        </form>
    @endcan

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">Roles</h2>
        @can('updateRoles', $user)
            <form method="POST" action="{{ route('admin.users.roles.update', $user) }}" class="flex flex-col items-start gap-3">
                @csrf
                @method('PUT')
                @foreach ($roles as $role)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="role_ids[]" value="{{ $role->id }}" class="size-4" @checked($user->roles->contains($role))>
                        {{ $role->name }}
                    </label>
                @endforeach
                <x-error name="role_ids.*" />
                <x-button>Save roles</x-button>
            </form>
        @else
            <p class="text-sm">{{ $user->roles->pluck('name')->join(', ') ?: 'No roles' }}</p>
        @endcan
    </section>

    <section class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold">Identity (KYC)</h2>
        <p class="text-sm">Level {{ $user->kyc_level->value }}: {{ $user->kyc_level->label() }}</p>

        @can('updateKyc', $user)
            <form method="POST" action="{{ route('admin.users.kyc.update', $user) }}" class="flex flex-col gap-3">
                @csrf
                @method('PUT')
                <div class="flex flex-col gap-1.5">
                    <label for="kyc_level" class="text-sm font-medium">New level</label>
                    <select id="kyc_level" name="kyc_level" class="rounded-lg border border-neutral-300 bg-white px-3 py-2.5 text-base dark:border-neutral-700 dark:bg-neutral-900">
                        @foreach (App\Enums\KycLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected($level === $user->kyc_level)>{{ $level->value }}: {{ $level->label() }}</option>
                        @endforeach
                    </select>
                    <x-error name="kyc_level" />
                </div>
                <x-input label="Reason" name="note" maxlength="500" required />
                <x-button>Save level</x-button>
            </form>
        @endcan

        <ul class="flex flex-col gap-1 text-sm">
            @foreach ($kycReviews as $kycReview)
                <li>{{ $kycReview->created_at->toDateString() }}: {{ $kycReview->old_level->value }} to {{ $kycReview->new_level->value }} by {{ $kycReview->reviewer?->name ?? 'deleted user' }}. {{ $kycReview->note }}</li>
            @endforeach
        </ul>
    </section>

    @if ($loginAttempts !== null)
        <section class="flex flex-col gap-3">
            <h2 class="text-lg font-semibold">Recent logins</h2>
            <x-login-attempts :login-attempts="$loginAttempts" />
        </section>
    @endif

    <p><a href="{{ route('admin.users.index') }}" class="font-medium underline underline-offset-4">Back to users</a></p>
</x-layout>
