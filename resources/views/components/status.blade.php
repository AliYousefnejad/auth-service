@if (session('status'))
    <p role="status" class="rounded-lg bg-emerald-100 px-3 py-2.5 text-sm text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ session('status') }}</p>
@endif
