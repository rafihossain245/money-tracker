@if (\App\Support\Turnstile::enabled())
    <div class="cf-turnstile min-h-16" data-sitekey="{{ config('services.turnstile.key') }}" data-size="flexible"></div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
