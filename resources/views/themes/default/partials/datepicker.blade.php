{{-- Календар на езика на страницата: ден.месец.година, седмицата от понеделник. --}}
<div class="dp" data-dp data-min="{{ $min ?? now()->addDay()->format('Y-m-d') }}">
  <input type="hidden" name="{{ $name }}" value="{{ $value ?? '' }}">
  <button type="button" class="input dp-show">{{ ($value ?? null) ? \Carbon\Carbon::parse($value)->format('d.m.Y') : __('shop.date_ph') }}</button>
  <div class="dp-pop" hidden></div>
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('[data-dp]').forEach(dp=>{
  const loc=document.documentElement.lang,inp=dp.querySelector('input'),show=dp.querySelector('.dp-show'),pop=dp.querySelector('.dp-pop');
  const min=new Date(dp.dataset.min+'T00:00');let cur=inp.value?new Date(inp.value+'T00:00'):new Date(min);cur.setDate(1);
  const pad=n=>String(n).padStart(2,'0'),iso=d=>d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());
  const wd=[...Array(7)].map((_,i)=>new Intl.DateTimeFormat(loc,{weekday:'short'}).format(new Date(2024,0,1+i)));
  const draw=()=>{const y=cur.getFullYear(),m=cur.getMonth(),first=(new Date(y,m,1).getDay()+6)%7,days=new Date(y,m+1,0).getDate();
    let h='<div class="dp-head"><button type="button" data-m="-1">‹</button><b>'+new Intl.DateTimeFormat(loc,{month:'long',year:'numeric'}).format(cur)+'</b><button type="button" data-m="1">›</button></div><div class="dp-grid">'+wd.map(w=>'<i>'+w+'</i>').join('')+'<span></span>'.repeat(first);
    for(let d=1;d<=days;d++){const dt=new Date(y,m,d),v=iso(dt);h+='<button type="button" data-d="'+v+'"'+(dt<min?' disabled':'')+(v===inp.value?' class="on"':'')+'>'+d+'</button>'}
    pop.innerHTML=h+'</div>'};
  show.addEventListener('click',e=>{e.stopPropagation();draw();pop.hidden=!pop.hidden});
  pop.addEventListener('click',e=>{e.stopPropagation();const b=e.target.closest('button');if(!b)return;
    if(b.dataset.m){cur.setMonth(cur.getMonth()+(+b.dataset.m));draw()}
    if(b.dataset.d){inp.value=b.dataset.d;const p=b.dataset.d.split('-');show.textContent=p[2]+'.'+p[1]+'.'+p[0];pop.hidden=true;inp.dispatchEvent(new Event('change',{bubbles:true}))}});
  document.addEventListener('click',()=>pop.hidden=true);
});
</script>
@endpush
@endonce
