{{-- FilePond (качването на файлове) няма български език: надписите му се превеждат тук, в браузъра. --}}
<script>
(function(){
  const T={'Remove':'Изтрий','Upload complete':'Качено','Uploading':'Качване','Upload cancelled':'Качването е спряно','Error during upload':'Грешка при качването','Error during load':'Грешка при зареждането','Error during revert':'Грешка при връщането','Error during remove':'Грешка при изтриването','Loading':'Зареждане','Waiting for size':'Изчакване на размера','Size not available':'Размерът не е известен','tap to cancel':'натиснете за отказ','tap to retry':'натиснете за нов опит','tap to undo':'натиснете за отмяна','Abort':'Спри','Retry':'Опитай пак','Cancel':'Отказ','Undo':'Отмени','Upload':'Качи','File is too large':'Файлът е твърде голям','File of invalid type':'Неподходящ вид файл','Field contains invalid files':'Има неподходящи файлове'};
  const RE=[[/^Maximum file size is (.+)$/,'Най-голям размер: $1'],[/^Expects (.+) or (.+)$/,'Позволени: $1 или $2'],[/^Drag & Drop your files or Browse$/,'Плъзнете файлове тук или изберете']];
  const tr=s=>{const t=s.trim();if(T[t])return s.replace(t,T[t]);for(const [r,v] of RE)if(r.test(t))return s.replace(t,t.replace(r,v));return null};
  const walk=root=>{root.querySelectorAll('.filepond--root').forEach(fp=>{
    const w=document.createTreeWalker(fp,NodeFilter.SHOW_TEXT);let n;while((n=w.nextNode())){const v=tr(n.nodeValue);if(v!==null&&v!==n.nodeValue)n.nodeValue=v}
    fp.querySelectorAll('[aria-label],[title]').forEach(e=>['aria-label','title'].forEach(a=>{const v=e.getAttribute(a)&&tr(e.getAttribute(a));if(v)e.setAttribute(a,v)}));
  })};
  new MutationObserver(()=>walk(document)).observe(document.documentElement,{childList:true,subtree:true,characterData:true});
  document.addEventListener('DOMContentLoaded',()=>walk(document));
})();
</script>
