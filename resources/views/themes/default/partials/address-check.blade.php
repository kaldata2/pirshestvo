{{-- Проверка на адрес по зоните: поле с data-addr-check, резултатът се показва отдолу. --}}
@once
@push('scripts')
<script>
(function(){const url=@json(lr('delivery.check'));
  document.querySelectorAll('[data-addr-check]').forEach(inp=>{
    const out=document.getElementById(inp.dataset.addrCheck),form=inp.form;let last='',t=null;
    const run=()=>{const v=inp.value.trim();if(v.length<5||v===last)return;last=v;out.hidden=false;out.className='dz-result';out.textContent=@json(__('extra.dz_checking'));
      (window.pirTok?pirTok():Promise.resolve(document.querySelector('meta[name=csrf-token]').content)).then(csrf=>fetch(url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({address:v})}))
        .then(r=>r.json()).then(d=>{if(d.state==='off'){out.hidden=true;return}
          out.className='dz-result '+(d.ok?'ok':'bad');out.textContent=d.message||'';
          if(d.ok&&form){const z=form.querySelector('[name="'+(inp.dataset.zoneField||'zone')+'"][value="'+d.zone+'"]');if(z&&!z.checked){z.checked=true;z.dispatchEvent(new Event('change',{bubbles:true}))}}
          ['lat','lng'].forEach(k=>{const f=form&&form.querySelector('[name='+k+']');if(f)f.value=d[k]??''});
          if(d.lat&&window.pirMap)window.pirMap.show(d.lat,d.lng,d.ok)})
        .catch(()=>{out.hidden=true;last=''})};
    inp.addEventListener('change',run);inp.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(run,1200)});
    inp.closest('form')?.querySelectorAll('[data-addr-run]').forEach(b=>b.addEventListener('click',()=>{last='';run()}));
    if(inp.value.trim().length>=5)run();
  })})();
</script>
@endpush
@endonce
