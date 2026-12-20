'use strict';
(() => {
 const dialog=document.getElementById('catalog-dialog');
 const search=document.getElementById('catalog-search');
 const button=document.querySelector('.catalog-search-toggle');
 const filters=document.getElementById('catalog-status');
 if(!dialog||!search||!button||!filters)return;
 search.hidden=search.hasAttribute('data-collapsed');
 button.addEventListener('click',()=>{
  search.hidden=!search.hidden;
  button.setAttribute('aria-expanded',String(!search.hidden));
  if(!search.hidden)document.getElementById('catalog-q').focus();
 });
 document.querySelectorAll('[data-catalog-open]').forEach((control)=>{
  control.addEventListener('click',()=>{
   const sortOnly=control.dataset.catalogOpen==='sort';
   filters.hidden=sortOnly;
   document.getElementById('catalog-dialog-title').textContent=sortOnly?'Urutkan Program':'Filter Program';
   dialog.showModal();
  });
 });
 dialog.addEventListener('close',()=>dialog.querySelector('form[action]').reset());
})();
