<dialog class="lightbox" id="lightbox" aria-label="{{ __('extra.gallery_title') }}">
  <img src="" alt="">
  <span class="lb-count" aria-live="polite"></span>
  <button type="button" class="lb-x" data-lb="close" aria-label="{{ __('extra.gallery_close') }}">×</button>
  <button type="button" class="lb-nav prev" data-lb="-1" aria-label="{{ __('extra.gallery_prev') }}">‹</button>
  <button type="button" class="lb-nav next" data-lb="1" aria-label="{{ __('extra.gallery_next') }}">›</button>
</dialog>
@push('scripts')
<script>
(function(){const d=document.getElementById('lightbox');if(!d)return;const img=d.querySelector('img');let list=[],i=0;
const cnt=d.querySelector('.lb-count');
function show(n){i=(n+list.length)%list.length;img.src=list[i].href;img.alt=list[i].querySelector('img').alt;cnt.textContent=(i+1)+' / '+list.length}
// Натискане върху снимката: лявата половина - назад, дясната - напред.
img.addEventListener('click',e=>{const r=img.getBoundingClientRect();show(i+(e.clientX<r.left+r.width/2?-1:1))});
img.addEventListener('mousemove',e=>{const r=img.getBoundingClientRect();img.style.cursor=e.clientX<r.left+r.width/2?'w-resize':'e-resize'});
// Плъзгане с пръст наляво-надясно.
let sx=null,sy=0;d.addEventListener('touchstart',e=>{sx=e.touches[0].clientX;sy=e.touches[0].clientY},{passive:true});
d.addEventListener('touchend',e=>{if(sx===null)return;const dx=e.changedTouches[0].clientX-sx,dy=e.changedTouches[0].clientY-sy;sx=null;if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy))show(i+(dx<0?1:-1))},{passive:true});
document.querySelectorAll('[data-lightbox] a').forEach((a,n,all)=>a.addEventListener('click',e=>{e.preventDefault();list=[...all];show(n);d.showModal()}));
d.addEventListener('click',e=>{const b=e.target.closest('[data-lb]');if(b){b.dataset.lb==='close'?d.close():show(i+Number(b.dataset.lb))}else if(e.target===d)d.close()});
d.addEventListener('keydown',e=>{if(e.key==='ArrowRight')show(i+1);if(e.key==='ArrowLeft')show(i-1)});})();
</script>
@endpush
