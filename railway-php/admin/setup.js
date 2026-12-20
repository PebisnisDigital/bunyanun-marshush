'use strict';
const box=document.getElementById('setup-code');
if(box && /^#setup=[a-f0-9]{64}$/.test(location.hash)){
  box.value=location.hash.slice(7);
  history.replaceState(null,'',location.pathname+location.search);
}

const invitation=document.getElementById('invite-code');
if(invitation && /^#invite=[a-f0-9]{64}$/.test(location.hash)){
  invitation.value=location.hash.slice(8);
  history.replaceState(null,'',location.pathname+location.search);
}
for(const b of document.querySelectorAll('[data-copy-invite]'))b.addEventListener('click',async()=>{
  const input=document.getElementById(b.dataset.copyInvite);
  try{await navigator.clipboard.writeText(input.value);b.textContent='Tersalin';}
  catch{input.focus();input.select();b.textContent='Salin teks terpilih';}
});
