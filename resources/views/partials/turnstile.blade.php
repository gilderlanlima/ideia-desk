@if (\App\Rules\Turnstile::enabled())
    <div class="mb-3">
        <div class="cf-turnstile" data-sitekey="{{ \App\Support\Settings::get('turnstile_site_key') }}" data-theme="auto" data-language="pt-br" data-size="flexible"></div>
        @error('cf-turnstile-response')<div class="text-danger small">{{ $message === 'validation.required' ? 'Confirme que você não é um robô.' : $message }}</div>@enderror
    </div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
