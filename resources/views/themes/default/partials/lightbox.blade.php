<dialog class="lightbox" id="lightbox" aria-label="{{ __('extra.gallery_title') }}">
  <img src="" alt="">
  <button type="button" class="lb-x" data-lb="close" aria-label="{{ __('extra.gallery_close') }}">×</button>
  <button type="button" class="lb-nav prev" data-lb="-1" aria-label="{{ __('extra.gallery_prev') }}">‹</button>
  <button type="button" class="lb-nav next" data-lb="1" aria-label="{{ __('extra.gallery_next') }}">›</button>
</dialog>
@push('scripts')
<script>
(function(){const d=document.getElementById('lightbox');if(!d)return;const img=d.querySelector('img');let list=[],i=0;
function show(n){i=(n+list.length)%list.length;img.src=list[i].href;img.alt=list[i].querySelector('img').alt}
document.querySelectorAll('[data-lightbox] a').forEach((a,n,all)=>a.addEventListener('click',e=>{e.preventDefault();list=[...all];show(n);d.showModal()}));
d.addEventListener('click',e=>{const b=e.target.closest('[data-lb]');if(b){b.dataset.lb==='close'?d.close():show(i+Number(b.dataset.lb))}else if(e.target===d)d.close()});
d.addEventListener('keydown',e=>{if(e.key==='ArrowRight')show(i+1);if(e.key==='ArrowLeft')show(i-1)});})();
</script>
@endpush
