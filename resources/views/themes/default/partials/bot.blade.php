{{-- Проверката на Cloudflare е невидима; показва се само ако Cloudflare се усъмни в посетителя. --}}
<input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
@if ($key = \App\Support\Bots::siteKey())
<div class="cf-turnstile" data-sitekey="{{ $key }}" data-theme="dark" data-appearance="interaction-only" data-language="{{ app()->getLocale() }}"></div>
@error('bot')<p class="err">{{ $message }}</p>@enderror
@once @push('scripts')<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endpush @endonce
@endif
