{{-- Споделяне: Facebook, Viber, WhatsApp и копиране на адреса. На телефон първо системното споделяне. --}}
@php($u = $url ?? url()->current())
<div class="share" data-share data-url="{{ $u }}" data-title="{{ $title }}">
  <span class="muted small">{{ __('extra.share') }}</span>
  <button type="button" class="share-btn share-native" data-share-native hidden aria-label="{{ __('extra.share') }}">@include('theme::partials.icon', ['name' => 'share', 'size' => 16])</button>
  <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($u) }}" target="_blank" rel="noopener" aria-label="Facebook">@include('theme::partials.social-icon', ['net' => 'facebook'])</a>
  <a class="share-btn" href="viber://forward?text={{ rawurlencode($title.' '.$u) }}" aria-label="Viber"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 3c-5 0-8 2.2-8 7.3 0 3 1.1 5 3 6.1V20l2.6-2.3c.8.1 1.6.2 2.4.2 5 0 8-2.2 8-7.6S17 3 12 3z"/><path d="M9.5 8.5c.3 2.6 2.4 4.7 5 5"/></svg></a>
  <a class="share-btn" href="https://wa.me/?text={{ rawurlencode($title.' '.$u) }}" target="_blank" rel="noopener" aria-label="WhatsApp"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 20l1.3-3.8A8 8 0 1 1 8 19z"/><path d="M9 9.2c.4 2.4 2.3 4.4 4.8 5l1-1.1 1.8.8c-.3 1.2-1.3 1.6-2 1.6-3.3-.4-6-3.1-6.4-6.4 0-.7.4-1.7 1.6-2l.8 1.8z"/></svg></a>
  <button type="button" class="share-btn" data-share-copy aria-label="{{ __('extra.share_copy') }}" data-done="{{ __('extra.share_copied') }}">@include('theme::partials.icon', ['name' => 'link', 'size' => 16])</button>
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('[data-share]').forEach(s=>{const u=s.dataset.url,t=s.dataset.title,n=s.querySelector('[data-share-native]');
if(navigator.share&&matchMedia('(pointer:coarse)').matches){n.hidden=false;n.onclick=()=>navigator.share({title:t,url:u}).catch(()=>{})}
const c=s.querySelector('[data-share-copy]');c.onclick=()=>{navigator.clipboard&&navigator.clipboard.writeText(u).then(()=>{c.title=c.dataset.done;c.classList.add('done');setTimeout(()=>c.classList.remove('done'),1500)})}});
</script>
@endpush
@endonce
