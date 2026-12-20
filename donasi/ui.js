const $=id=>document.getElementById(id);
const fmt=n=>new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(n);
const states={pending:'Menunggu verifikasi',verified:'Donasi terverifikasi',rejected:'Konfirmasi ditolak'};
const pageParams=new URLSearchParams(location.search);
const isAdmin=pageParams.has('admin');
const requestedProgram=isAdmin?null:pageParams.get('program');
if(isAdmin){document.body.classList.remove('with-public-dock');document.querySelector('.public-dock')?.setAttribute('hidden','');}
let config, draft, adminKey='';
const el=(tag,text)=>{const n=document.createElement(tag);n.textContent=text;return n;};
async function api(action,{id,key,data}={}){
 const url=new URL('/api/donations',location.origin);url.searchParams.set('action',action);if(id)url.searchParams.set('id',id);if(action==='config'&&requestedProgram!==null)url.searchParams.set('program',requestedProgram);
 const r=await fetch(url,{method:data?'POST':'GET',headers:{...(data?{'Content-Type':'application/json'}:{}),...(key?{Authorization:'Bearer '+key}:{})},body:data?JSON.stringify(data):undefined,cache:'no-store'});
 let body;try{body=await r.json();}catch{throw Error('Layanan donasi belum tersedia.');}
 if(!r.ok)throw Error(body.error||'Layanan belum tersedia.');return body;
}
const operation=(action,input={})=>api(action,{...input,key:adminKey});
function moveTo(id){const node=$(id);node.hidden=false;node.querySelector('h2')?.focus();node.scrollIntoView({block:'start'});}
function donorError(e){$('donorError').textContent=e.message;$('donorError').scrollIntoView({block:'nearest'});}
function showResult(d){
 $('resultLabel').textContent=states[d.status];
 $('resultDetails').textContent=fmt(d.amount)+' · '+(d.method==='qris'?'QRIS':'Transfer bank')+(d.status==='pending'?'. Pengurus belum memverifikasi pembayaran.':'');
 $('donationId').textContent=d.id;moveTo('result');
}
async function copy(value,btn){try{await navigator.clipboard.writeText(value);btn.textContent='Tersalin';}catch{btn.textContent='Salin manual dari teks di atas';}}
function showPayment(){
 $('total').textContent=fmt(draft.amount);const details=$('details');details.replaceChildren();
 if(config.mode!=='live'){
  for(const name of ['BCA','Mandiri']){
   const row=el('div','');row.className='bankoption';row.append(el('strong',name),el('p','Rekening belum ditampilkan.'));details.append(row);
  }
 }else if(draft.method==='transfer'){
  for(const b of config.banks){
   const row=el('div','');row.className='bankoption';
   const btn=el('button','Salin nomor rekening '+b.bank);btn.type='button';btn.className='secondary';btn.onclick=()=>copy(b.account,btn);
   row.append(el('strong',b.bank),el('p',b.account),el('p','a.n. '+b.holder),btn);details.append(row);
  }
 }else{
  const qr=el('img','');qr.src=config.qris;qr.alt='QRIS resmi penerima donasi';
  details.append(el('strong','Pindai QRIS dan ketik nominal di aplikasi pembayaran'),qr,el('p','Cocokkan nama merchant sebelum membayar.'));
 }
 $('confirm').hidden=config.mode!=='live';
 $('paymentNote').textContent=config.mode==='live'?'Setelah membayar, kirim konfirmasi. Pengurus akan memeriksa riwayat transaksi.':'Pembayaran belum dibuka. Data yang Anda isi belum dikirim atau disimpan.';
}
$('start').onsubmit=e=>{
 e.preventDefault();$('donorError').textContent='';
 const amount=Number($('amount').value),payer=$('payer').value.trim(),method=document.querySelector('#methodChoice input:checked').value;
 const email=$('email').value.trim();let wa=$('wa').value.trim().replace(/[\s()-]/g,''); if(/^08/.test(wa))wa='+62'+wa.slice(1);if(/^628/.test(wa))wa='+'+wa;
 if(!/^\+628[0-9]{7,11}$/.test(wa)){donorError(Error('Periksa nomor WhatsApp. Gunakan awalan 08 atau +62.'));$('wa').focus();return;}
 if(!Number.isSafeInteger(amount)||amount<1000||amount>100000000||payer.length<2){donorError(Error('Periksa nominal dan nama pengirim.'));return;}
 if(!draft||draft.amount!==amount||draft.method!==method||draft.payer!==payer||draft.email!==email||draft.wa!==wa)draft={id:crypto.randomUUID(),amount,payer,method,email,wa,...(config.program?{program:config.program.slug}:{})};
 $('result').hidden=true;$('start').hidden=true;showPayment();moveTo('payment');
};
$('confirm').onclick=async e=>{
 const btn=e.currentTarget;btn.disabled=true;$('edit').disabled=true;$('methodChoice').disabled=true;$('donorError').textContent='';
 try{const result=await operation('create',{data:draft});$('payment').hidden=true;showResult(result);}catch(err){donorError(err);}finally{btn.disabled=false;$('edit').disabled=false;$('methodChoice').disabled=false;}
};
$('edit').onclick=()=>{$('payment').hidden=true;moveTo('start');$('amount').focus();};
$('copyId').onclick=e=>copy($('donationId').textContent,e.currentTarget);
$('trackLink').onclick=()=>{$('track').open=true;};
$('methodChoice').onchange=e=>{
 const method=e.target.value;
 if(draft && draft.method!==method){draft={...draft,id:crypto.randomUUID(),method};showPayment();}
};
$('track').querySelector('form').onsubmit=async e=>{e.preventDefault();$('donorError').textContent='';try{const d=await operation('status',{id:$('trackId').value.trim()});$('payment').hidden=true;$('start').hidden=true;showResult(d);}catch(err){donorError(err);}};
for(const btn of document.querySelectorAll('[data-amount]')){
 btn.setAttribute('aria-pressed','false');btn.onclick=()=>{$('amount').value=btn.dataset.amount;$('amount').dispatchEvent(new Event('input'));};
}
$('amount').addEventListener('input',()=>{for(const b of document.querySelectorAll('[data-amount]'))b.setAttribute('aria-pressed',String(b.dataset.amount===$('amount').value));});
async function refresh(){
 const data=await operation('admin');$('adminTotal').textContent=fmt(data.total)+' · '+data.count+' donasi';
 $('entries').replaceChildren();
 if(!data.rows.length)$('entries').append(el('p','Belum ada konfirmasi.'));
 for(const d of data.rows){
  const row=el('article','');row.append(el('strong',fmt(d.amount)+' · '+(d.method==='qris'?'QRIS':'Transfer bank')),el('p',d.payer+' · '+states[d.status]),el('p',new Intl.DateTimeFormat('id-ID',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Jakarta'}).format(new Date(d.created_at))+' WIB'),el('code',d.id));if(d.email)row.append(el('p','Email: '+d.email));if(d.whatsapp)row.append(el('p','WhatsApp: '+d.whatsapp));if(d.settlement_ref)row.append(el('p','Ref: '+d.settlement_ref));
  if(d.status==='pending'){
   const form=el('form','');const label=el('label','Referensi mutasi bank / QRIS');const ref=el('input','');ref.maxLength=100;ref.placeholder='Nomor referensi transaksi asli';label.append(ref);
   const accept=el('button','Verifikasi'),reject=el('button','Tolak');accept.type=reject.type='button';accept.className=reject.className='secondary';form.onsubmit=e=>e.preventDefault();
   async function review(status){$('adminError').textContent='';if(config.mode==='live'&&!window.confirm(status==='verified'?'Lanjut setelah dana dan nominalnya cocok di riwayat transaksi?':'Tolak konfirmasi ini?'))return;accept.disabled=reject.disabled=true;try{await operation('review',{data:{id:d.id,status,ref:ref.value}});await refresh();}catch(err){$('adminError').textContent=err.message;}finally{accept.disabled=reject.disabled=false;}}
   accept.onclick=()=>review('verified');reject.onclick=()=>review('rejected');form.append(label,accept,reject);row.append(form);
  }
  $('entries').append(row);
 }
 $('adminList').hidden=false;
}
$('adminLogin').onsubmit=async e=>{e.preventDefault();adminKey=$('key').value;$('key').value='';$('adminError').textContent='';try{await refresh();$('adminLogin').hidden=true;}catch(err){adminKey='';$('adminError').textContent=err.message;}};
$('logout').onclick=()=>location.reload();
$('reload').onclick=async()=>{try{$('adminError').textContent='';await refresh();}catch(err){$('adminError').textContent=err.message;}};
try{
 config=await api('config');
 const live=config.mode==='live';
 $('mode').hidden=live;
 $('mode').textContent='Pembayaran belum dibuka.';
 if(requestedProgram!==null){
  if(!config.program||!config.program.open){$('mode').hidden=false;throw Error('Program ini tidak menerima donasi. Kembali ke halaman Program untuk memilih program lain.');}
  $('programName').textContent=config.program.title;
 }
 $('trackLink').hidden=isAdmin||!live;
 $('track').hidden=!live;$('manage').hidden=!live;
 const transferRadio=$('methodChoice').querySelector('[value="transfer"]');
 const qrisRadio=$('methodChoice').querySelector('[value="qris"]');
 const transferOn=live&&Array.isArray(config.banks)&&config.banks.length>0;
 const qrisOn=live&&typeof config.qris==='string'&&config.qris.length>0;
 transferRadio.disabled=live&&!transferOn;transferRadio.closest('label').hidden=live&&!transferOn;
 qrisRadio.disabled=!qrisOn;qrisRadio.closest('label').hidden=!qrisOn;
 if(live&&qrisOn&&!transferOn)qrisRadio.checked=true;else transferRadio.checked=true;
 $('methodChoice').hidden=!live||!qrisOn||!transferOn;
 if(isAdmin&&!live)throw Error('Panel verifikasi belum aktif.');
 $(isAdmin?'admin':'donor').hidden=false;
}catch(err){$('mode').textContent=err.message;}
