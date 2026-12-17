{{-- Карта на зоните: кухнята и кръговете. Leaflet е при нас, плочките са от CARTO (OpenStreetMap). --}}
@if ($map)
<div class="dz-map" data-dz-map='@json($map)' role="img" aria-label="{{ __('extra.dz_map_label') }}"></div>
<p class="muted small dz-credit">© <a href="https://www.openstreetmap.org/copyright" rel="noopener" target="_blank">OpenStreetMap</a> · © <a href="https://carto.com/attributions" rel="noopener" target="_blank">CARTO</a></p>
@once
@push('scripts')
<script>
window.pirMap=(function(){let ready=null;const load=()=>ready||(ready=new Promise(res=>{const c=document.createElement('link');c.rel='stylesheet';c.href=@json(asset('vendor/leaflet/leaflet.css'));document.head.appendChild(c);const s=document.createElement('script');s.src=@json(asset('vendor/leaflet/leaflet.js'));s.onload=res;document.head.appendChild(s)}));
  const maps=[];
  function draw(el){const d=JSON.parse(el.dataset.dzMap);const light=document.documentElement.dataset.theme==='light';
    const m=L.map(el,{scrollWheelZoom:false,attributionControl:false}).setView(d.center,11);
    L.tileLayer('https://{s}.basemaps.cartocdn.com/'+(light?'light_all':'dark_all')+'/{z}/{x}/{y}{r}.png',{maxZoom:18,subdomains:'abcd'}).addTo(m);
    const gold='#D8B26A';let biggest=null;
    d.zones.forEach((z,i)=>{const c=L.circle(d.center,{radius:z.km*1000,color:gold,weight:1.5,opacity:.9,fillColor:gold,fillOpacity:.06+i*.04}).addTo(m).bindTooltip(z.name+' · '+z.fee,{sticky:true});if(!biggest)biggest=c});
    L.circleMarker(d.center,{radius:7,color:'#0E1D18',weight:2,fillColor:gold,fillOpacity:1}).addTo(m).bindTooltip(@json(__('extra.dz_kitchen')));
    if(biggest)m.fitBounds(biggest.getBounds(),{padding:[10,10]});
    const o={map:m,pin:null,show(lat,lng,ok){if(this.pin)this.pin.remove();this.pin=L.circleMarker([lat,lng],{radius:9,color:'#fff',weight:2,fillColor:ok?'#5FB878':'#E06C5A',fillOpacity:1}).addTo(m);m.setView([lat,lng],Math.max(m.getZoom(),12))}};
    el._pir=o;maps.push(o);return o}
  function init(){document.querySelectorAll('[data-dz-map]').forEach(el=>{if(el._pir||el.hidden)return;
    const io=new IntersectionObserver(es=>{if(es[0].isIntersecting){io.disconnect();load().then(()=>draw(el))}},{rootMargin:'200px'});io.observe(el)})}
  document.addEventListener('DOMContentLoaded',init);
  return {init,show(lat,lng,ok){maps.forEach(o=>o.show(lat,lng,ok))},load}})();
</script>
@endpush
@endonce
@endif
