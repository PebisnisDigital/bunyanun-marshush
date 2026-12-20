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

(() => {
 const result=document.getElementById('team-direct-result'),feedback=document.getElementById('team-direct-feedback');
 if(!result||!feedback)return;
 const chat=document.getElementById('team-direct-chat');
 const close=document.getElementById('team-direct-close');
 const buttons=()=>[...document.querySelectorAll('[data-team-direct]')];
 const showButtons=()=>buttons().forEach(b=>{b.hidden=false;});
 const roster=document.getElementById('team-admin-list');
 async function refreshRoster(endpoint,id){
   const current=roster?.querySelector('[data-team-staff="'+Number(id)+'"] [data-team-status]');
   if(current)current.textContent='Aktif';
   const response=await fetch(endpoint.href,{credentials:'same-origin',cache:'no-store',redirect:'error'});
   if(!response.ok)return;
   const fresh=new DOMParser().parseFromString(await response.text(),'text/html').getElementById('team-admin-list');
   if(fresh&&roster){roster.replaceChildren(...Array.from(fresh.children));showButtons();}
 }
 const tell=(message,error=false)=>{
   feedback.textContent=message;feedback.className=error?'error':'notice';feedback.hidden=false;
 };
 function clear(){
   chat.value='';result.hidden=true;
   const copy=result.querySelector('[data-copy-invite]');
   if(copy)copy.textContent='Salin chat WA';
 }
 close.addEventListener('click',()=>{clear();location.reload();});
 window.addEventListener('pagehide',clear);
 let busy=false;
 showButtons();
 document.addEventListener('submit',async e=>{
     const button=e.submitter;
     if(!button?.matches('[data-team-direct]'))return;
     const form=e.target;
     e.preventDefault();
     if(busy)return;
     if(!result.hidden){tell('Salin akses yang sudah tampil, lalu klik Selesai sebelum membuat akses lain.',true);result.scrollIntoView({block:'nearest'});return;}
     const body=new FormData(form);body.set('action',button.value);
     busy=true;buttons().forEach(b=>b.disabled=true);tell('Menyiapkan akses admin…');
     try{
       // A submit control named "action" shadows the form.action property.
       const endpoint=new URL(form.getAttribute('action')||location.pathname,location.href);
       if(endpoint.origin!==location.origin)throw new Error('Alamat aktivasi tidak valid.');
       const response=await fetch(endpoint.href,{method:'POST',body,credentials:'same-origin',redirect:'error',cache:'no-store'});
       if(!(response.headers.get('content-type')||'').includes('application/json')){
         if(response.status===401||response.status===403)throw new Error('Sesi atau izin tidak berlaku. Muat ulang halaman dan masuk kembali jika diminta.');
         throw new Error('Akses belum bisa dikonfirmasi. Muat ulang dan cek daftar admin sebelum mencoba lagi.');
       }
       const data=await response.json();
       if(!response.ok||!data.password)throw new Error(data.error||'Akses belum dapat dikonfirmasi.');
       const guide={
         Superadmin:'Program untuk kelola program donasi, Artikel untuk publikasi, Donasi untuk laporan, dan Pengaturan → Beranda untuk mengatur halaman depan.',
         Admin:'Gunakan Artikel untuk publikasi, Donasi untuk laporan, dan Analitik untuk statistik.',
         'Editor Artikel':'Buka Artikel untuk menulis, cek skor SEO, atau terbitkan tulisan.',
         Marketing:'Buka Analitik untuk melihat statistik dan Dashboard SEO.',
         Keuangan:'Buka Donasi untuk melihat laporan dan transaksi terkonfirmasi.'
       };
       chat.value=[
         'Assalamu’alaikum, Bapak/Ibu. Berikut akses '+data.role+' website Bunyanun Marshush.',
         '',
         'Login: '+data.login,
         'Email: '+data.email,
         'Sandi sementara: '+data.password,
         '',
         'Setelah masuk, ganti sandi sementara dengan sandi pribadi. Sandi sementara berlaku 48 jam.',
         'Panduan: '+(guide[data.role]||'Buka menu yang tersedia sesuai peran akun.'),
         'Tutorial admin: '+new URL('/tutorial',data.login).href,
         'Kalau ada kendala saat masuk, kabari saya ya.'
       ].join('\n');
       result.hidden=false;tell('Akun aktif untuk '+data.email+'. Salin chat sebelum menutup halaman.');
       result.scrollIntoView({block:'nearest'});
       refreshRoster(endpoint,data.id).catch(()=>{});
     }catch(err){
       tell(err instanceof SyntaxError?'Akses belum bisa dikonfirmasi. Muat ulang dan cek daftar admin.':err.message,true);
     }finally{busy=false;buttons().forEach(b=>b.disabled=false);}
 });
})();
