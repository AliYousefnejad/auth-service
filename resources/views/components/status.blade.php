@if (session('status'))
    <p role="status" class="text-sm text-green-700 dark:text-green-400">{{ session('status') }}</p>
@endif
