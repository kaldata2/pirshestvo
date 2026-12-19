{{-- Избор на час като календара: 24-часово, през половин час, без полето на браузъра. --}}
<div class="dp" data-tp>
  <input type="hidden" name="{{ $name }}" value="{{ $value ?? '' }}">
  <button type="button" class="input dp-show" aria-haspopup="true">{{ ($value ?? null) ?: __('extra.time_ph') }}</button>
  <div class="dp-pop tp-pop" hidden>
    <div class="tp-grid">@for ($m = ($from ?? 8) * 60; $m <= ($to ?? 23) * 60 + 30; $m += 30)@php($t = sprintf('%02d:%02d', intdiv($m, 60), $m % 60))<button type="button" data-t="{{ $t }}" @class(['on' => ($value ?? '') === $t])>{{ $t }}</button>@endfor</div>
  </div>
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('[data-tp]').forEach(tp=>{
  const inp=tp.querySelector('input'),show=tp.querySelector('.dp-show'),pop=tp.querySelector('.dp-pop');
  show.addEventListener('click',e=>{e.stopPropagation();pop.hidden=!pop.hidden;if(!pop.hidden){const on=pop.querySelector('.on')||pop.querySelector('[data-t="18:00"]');on&&on.scrollIntoView({block:'center'})}});
  pop.addEventListener('click',e=>{e.stopPropagation();const b=e.target.closest('[data-t]');if(!b)return;
    pop.querySelectorAll('.on').forEach(x=>x.classList.remove('on'));b.classList.add('on');inp.value=b.dataset.t;show.textContent=b.dataset.t;pop.hidden=true;inp.dispatchEvent(new Event('change',{bubbles:true}))});
  document.addEventListener('click',()=>pop.hidden=true);
});
</script>
@endpush
@endonce
