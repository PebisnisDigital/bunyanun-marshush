'use strict';
(() => {
 const f=document.querySelector('#zakat-calc');
 const at=id=>document.getElementById(id);
 const val=k=>Number(f.elements[k].value)||0;
 const n=k=>Math.max(0,val(k));
 const rp=new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0});
 const active=()=>f.elements.kind.value;
 function showFields(){
   for (const key of ['profesi','maal']){
     const e=at(key);e.hidden=active()!==key;
     for (const input of e.querySelectorAll('input')) input.disabled=e.hidden;
   }
 }
 f.addEventListener('input',()=>{showFields();at('result').hidden=true;});
 f.addEventListener('submit',e=>{
   e.preventDefault();
   if(!f.reportValidity())return;
   const profession=active()==='profesi';
   const total=Math.max(0,profession?n('income')+n('other')-n('expense'):n('asset')+n('receivable')+n('cash')-n('debt'));
   const nisab=85*n('gold')/(profession&&f.elements.period.value==='month'?12:1);
   const below=total<nisab;
   at('total').textContent=rp.format(total);
   at('nisab').textContent=rp.format(nisab);
   at('due').textContent=rp.format(below?0:total/40);
   at('below').hidden=!below;
   at('result').hidden=false;
 });
 showFields();
 f.hidden=false;
})();
