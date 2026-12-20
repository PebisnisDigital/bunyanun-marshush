'use strict';
(() => {
 const form=document.getElementById('bun-home-form'), mode=document.getElementById('bun-article-mode');
 if(!form||!mode)return;
 const manual=document.getElementById('bun-manual-articles'), card=document.getElementById('bun-home-preview-card');
 const list=document.getElementById('bun-home-slides'), template=document.getElementById('bun-home-slide-template');
 const add=document.getElementById('bun-home-add-slide'), status=document.getElementById('bun-home-slide-count');
 const pending=new Set();
 const sync=()=>{manual.hidden=mode.value!=='manual';};
 mode.addEventListener('change',sync); sync();
 function syncSlides(){
   const slides=[...list.children];
   slides.forEach((row,index)=>{
     const name=row.querySelector('[data-slide-name]').value.trim();
     row.querySelector('[data-slide-title]').textContent='Slide '+(index+1)+(name?' · '+name:'');
     row.querySelectorAll('[name]').forEach(el=>{el.name=el.name.replace(/^slides\[[^\]]+\]/,'slides['+index+']');});
     row.querySelector('[data-slide-move="up"]').disabled=index===0;
     row.querySelector('[data-slide-move="down"]').disabled=index===slides.length-1;
   });
   add.disabled=slides.length>=Number(list.dataset.max);
   status.textContent=slides.length+' / '+list.dataset.max+' slide';
 }
 const setPhoto=(box,url)=>{
   const image=box.querySelector('[data-photo-preview]');
   image.src=url||box.dataset.fallback;
 };
 function syncPhoto(box){
   const url=box.querySelector('[data-photo-url]').value.trim(), asset=box.querySelector('[data-photo-asset]').value;
   if(url&&!/^https:\/\//i.test(url)){setPhoto(box,'');return;}
   setPhoto(box,url||(/^\/home-media\/\d+$/.test(asset)?'/admin/?tab=pengaturan&area=beranda&asset=photo&id='+asset.split('/').pop():''));
 }
 add.addEventListener('click',()=>{
   if(add.disabled)return;
   const row=template.content.firstElementChild.cloneNode(true);
   list.append(row);row.open=true;syncSlides();row.querySelector('[data-slide-name]').focus();
 });
 list.addEventListener('input',e=>{if(e.target.matches('[data-slide-name]'))syncSlides();});
 list.addEventListener('click',e=>{
   const button=e.target.closest('button');
   const row=button?.closest('[data-home-slide]');if(!row)return;
   if(button.matches('[data-slide-remove]')){
     const box=row.querySelector('[data-home-photo]');
     if(pending.has(box))return;
     const next=row.nextElementSibling||row.previousElementSibling;
     row.remove();syncSlides();(next?.querySelector('summary')||add).focus();
   }else if(button.dataset.slideMove){
     if(button.dataset.slideMove==='up'&&row.previousElementSibling)row.previousElementSibling.before(row);
     if(button.dataset.slideMove==='down'&&row.nextElementSibling)row.nextElementSibling.after(row);
     syncSlides();(button.disabled?row.querySelector('summary'):button).focus();
   }
 });
 form.addEventListener('click',e=>{
   const button=e.target.closest('[data-photo-reset]');if(!button)return;
   const box=button.closest('[data-home-photo]');if(pending.has(box))return;
   box.querySelector('[data-photo-url]').value='';
   box.querySelector('[data-photo-asset]').value='';
   box.querySelector('[data-photo-status]').textContent='';
   syncPhoto(box);
 });
 form.addEventListener('change',async e=>{
   const box=e.target.closest('[data-home-photo]');if(!box)return;
   if(e.target.matches('[data-photo-url]')){syncPhoto(box);return;}
   if(!e.target.matches('[data-photo-file]'))return;
   const file=e.target.files[0];e.target.value='';if(!file||pending.has(box))return;
   const notice=box.querySelector('[data-photo-status]');
   if(file.size>2*1024*1024){notice.textContent='Ukuran maksimal 2 MB.';return;}
   pending.add(box);e.target.disabled=true;
   const url=box.querySelector('[data-photo-url]'), reset=box.querySelector('[data-photo-reset]');
   url.disabled=true;reset.disabled=true;notice.textContent='Mengunggah foto…';
   try{
     const data=new FormData();data.set('csrf',form.elements.csrf.value);data.set('action','home-upload');data.set('photo',file);
     const endpoint=new URL(form.getAttribute('action')||location.pathname,location.href);
     if(endpoint.origin!==location.origin)throw new Error('Alamat unggah tidak valid.');
     const res=await fetch(endpoint.href,{method:'POST',body:data,credentials:'same-origin',redirect:'error'});
     const result=await res.json();
     if(!res.ok||!/^\/home-media\/[1-9]\d{0,9}$/.test(result.path||''))throw new Error(result.error||'Unggahan gagal. Muat ulang jika sesi habis.');
     box.querySelector('[data-photo-asset]').value=result.path;url.value='';syncPhoto(box);
     notice.textContent='Foto siap. Simpan draf atau terbitkan untuk menerapkan.';
   }catch(err){notice.textContent=err.message||'Foto belum terunggah.';}
   finally{pending.delete(box);e.target.disabled=false;url.disabled=false;reset.disabled=false;}
 });
 form.addEventListener('invalid',e=>{
   for(let node=e.target.parentElement;node&&node!==form;node=node.parentElement)if(node.tagName==='DETAILS')node.open=true;
 },true);
 form.addEventListener('submit',e=>{
   if(pending.size){e.preventDefault();status.textContent='Tunggu unggahan selesai sebelum melanjutkan.';return;}
   if(e.submitter?.value==='home-preview'){
     card.hidden=false;
     requestAnimationFrame(()=>card.scrollIntoView({block:'start'}));
   }
 });
 syncSlides();
})();
