'use strict';
(() => {
 const form=document.getElementById('bun-home-form'), mode=document.getElementById('bun-article-mode');
 if(!form||!mode)return;
 const manual=document.getElementById('bun-manual-articles'), card=document.getElementById('bun-home-preview-card');
 const sync=()=>{manual.hidden=mode.value!=='manual';};
 mode.addEventListener('change',sync); sync();
 form.addEventListener('submit',e=>{
   if(e.submitter?.value==='home-preview'){
     card.hidden=false;
     requestAnimationFrame(()=>card.scrollIntoView({block:'start'}));
   }
 });
})();
