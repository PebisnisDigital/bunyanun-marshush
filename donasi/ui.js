const $=id=>document.getElementById(id);
const fmt=n=>new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(n);
const states={pending:'Menunggu verifikasi',verified:'Donasi terverifikasi',rejected:'Konfirmasi ditolak'};
const isAdmin=new URLSearchParams(location.search).has('admin');
const demoKey='bunyanun-donasi-demo-v1';
let config, draft, adminKey='';
const el=(tag,text)=>{const n=document.createElement(tag);n.textContent=text;return n;};
async function api(action,{id,key,data}={}){
 const url=new URL('/api/donations',location.origin);url.searchParams.set('action',action);if(id)url.searchParams.set('id',id);
 const r=await fetch(url,{method:data?'POST':'GET',headers:{...(data?{'Content-Type':'application/json'}:{}),...(key?{Authorization:'Bearer '+key}:{})},body:data?JSON.stringify(data):undefined,cache:'no-store'});
 let body;try{body=await r.json();}catch{throw Error('Layanan donasi belum tersedia.');}
 if(!r.ok)throw Error(body.error||'Layanan belum tersedia.');return body;
}
function readDemo(){return JSON.parse(localStorage.getItem(demoKey)||'[]');}
function saveDemo(rows){localStorage.setItem(demoKey,JSON.stringify(rows));}
async function operation(action,input={}){
 if(config.mode!=='demo')return api(action,{...input,key:adminKey});
 const entries=readDemo();
 if(action==='create'){
  let d=entries.find(x=>x.id===input.data.id);
  if(!d){d={...input.data,created_at:new Date().toISOString(),status:'pending'};entries.push(d);saveDemo(entries);}return d;
 }
 if(action==='status'){const d=entries.find(x=>x.id===input.id);if(!d)throw Error('Kode tidak ditemukan di browser demo ini.');return d;}
 if(action==='admin'){const verified=entries.filter(x=>x.status==='verified');return {rows:entries.slice().reverse(),total:verified.reduce((sum,x)=>sum+x.amount,0),count:verified.length};}
 if(action==='review'){
  const {id,status,ref}=input.data;const d=entries.find(x=>x.id===id && x.status==='pending');
  if(!d)throw Error('Donasi sudah diproses.');const normalized=ref.trim().toUpperCase();
  if(status==='verified'){
   if(!/^[A-Z0-9./_-]{4,100}$/.test(normalized))throw Error('Masukkan referensi simulasi, misalnya DEMO-001.');
   if(entries.some(x=>x.settlement_ref===normalized))throw Error('Referensi sudah dipakai.');
   d.settlement_ref=normalized;
  }
  d.status=status;d.reviewed_at=new Date().toISOString();saveDemo(entries);return d;
 }
}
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
 if(config.mode==='demo'){
  details.append(el('strong',draft.method==='transfer'?'Transfer bank (simulasi)':'QRIS statis (simulasi)'),el('p','Tidak ada nomor rekening atau kode QR aktif di preview ini.'));
 }else if(draft.method==='transfer'){
  const btn=el('button','Salin nomor rekening');btn.type='button';btn.className='secondary';btn.onclick=()=>copy(config.account,btn);
  details.append(el('strong',config.bank),el('p',config.account),el('p','a.n. '+config.holder),btn);
 }else{
  const qr=el('img','');qr.src=config.qris;qr.alt='QRIS resmi penerima donasi';
  details.append(el('strong','Pindai QRIS dan ketik nominal di aplikasi pembayaran'),qr,el('p','Cocokkan nama merchant sebelum membayar.'));
 }
 $('confirm').textContent=config.mode==='demo'?'Simulasikan konfirmasi':'Sudah bayar · Kirim konfirmasi';
 $('paymentNote').textContent=config.mode==='demo'?'Ini uji alur saja. Jangan transfer uang.':'Setelah membayar, konfirmasi di bawah. Pengurus akan memeriksa mutasi rekening atau riwayat QRIS.';
}
$('start').onsubmit=e=>{
 e.preventDefault();$('donorError').textContent='';
 const amount=Number($('amount').value),payer=$('payer').value.trim(),method=document.querySelector('#methodChoice input:checked').value;
 if(!Number.isSafeInteger(amount)||amount<1000||amount>100000000||payer.length<2){donorError(Error('Periksa nominal dan nama pengirim.'));return;}
 if(!draft||draft.amount!==amount||draft.method!==method||draft.payer!==payer)draft={id:crypto.randomUUID(),amount,payer,method};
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
  const row=el('article','');row.append(el('strong',fmt(d.amount)+' · '+(d.method==='qris'?'QRIS':'Transfer bank')),el('p',d.payer+' · '+states[d.status]),el('p',new Intl.DateTimeFormat('id-ID',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Jakarta'}).format(new Date(d.created_at))+' WIB'),el('code',d.id));if(d.settlement_ref)row.append(el('p','Ref: '+d.settlement_ref));
  if(d.status==='pending'){
   const form=el('form','');const label=el('label','Referensi mutasi bank / QRIS');const ref=el('input','');ref.maxLength=100;ref.placeholder=config.mode==='demo'?'DEMO-001':'Nomor referensi transaksi asli';label.append(ref);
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
 if(config.mode==='unavailable')throw Error('Donasi belum dibuka. Belum ada pembayaran yang bisa diproses.');
 $('mode').hidden=config.mode==='live';$('mode').textContent='Pratinjau untuk ditinjau. Tidak menerima pembayaran sungguhan. Data uji hanya tersimpan di browser ini.';
 $(isAdmin?'admin':'donor').hidden=false;
 $('trackLink').hidden=isAdmin;
 if(config.mode==='demo'){$('payerHint').textContent='Gunakan nama contoh. Data simulasi tidak dikirim ke pengurus.';$('manage').textContent='Panel admin simulasi';$('logout').hidden=true;}
 if(isAdmin && config.mode==='demo'){$('adminLogin').hidden=true;await refresh();}
}catch(err){$('mode').textContent=err.message;}
