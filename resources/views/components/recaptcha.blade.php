@pushOnce('head')
    <script src="{{ config('services.recaptcha.url') }}/api.js" async defer></script>
@endPushOnce

<div class="flex flex-col gap-1.5">
    <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}"></div>
    <x-error name="g-recaptcha-response" />
</div>
