<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1b1b1b">
  <h2 style="color:#0E1D18">{{ __('shop.confirm_subject') }}</h2>
  <p>{{ __('shop.confirm_text') }}</p>
  <p><a href="{{ lr('newsletter.confirm', $sub->token, $sub->locale) }}" style="display:inline-block;background:#D8B26A;color:#1A1408;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:bold">{{ __('shop.confirm_btn') }}</a></p>
</div>
