<x-layout title="Allow access?">
    <p><strong class="break-all">{{ $client->name }}</strong> wants to use your account {{ $user->email }}.</p>

    @if (count($scopes) > 0)
        <ul class="list-disc pl-5 text-sm">
            @foreach ($scopes as $scope)
                <li>{{ $scope->description }}</li>
            @endforeach
        </ul>
    @endif

    <div class="flex gap-3">
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-button>Allow</x-button>
        </form>
        <form method="POST" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->state }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <x-button variant="secondary">Cancel</x-button>
        </form>
    </div>
</x-layout>
