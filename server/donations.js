import { createHash, timingSafeEqual } from 'node:crypto';
import {programById} from '../donasi/programs.js';
const uuid = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
const digest = x=>createHash('sha256').update(x).digest();
const view = ({id,amount,method,status,campaign,created_at,reviewed_at})=>({id,amount,method,status,campaign,created_at,reviewed_at});
const base = (status, body)=>({status,body});
export function config(env,host='') {
 const allowed=(env.DONASI_HOSTS||'').split(',').map(x=>x.trim().toLowerCase()).filter(Boolean);
 if(env.DONASI_LIVE!=='1'||!allowed.includes(host)||!env.DATABASE_URL||!(env.DONASI_ADMIN_KEY?.length>=32)) return {mode:'unavailable'};
 let qris;
 try{const u=new URL(env.DONASI_QRIS_URL);if(u.protocol==='https:'&&!u.username&&!u.password)qris=u.href;}catch{}
 const normalize=b=>({bank:String(b.bank||'').trim(),account:String(b.account||'').trim(),holder:String(b.holder||'').trim()});
 let banks=[];
 try{const raw=env.DONASI_BANKS_JSON?JSON.parse(env.DONASI_BANKS_JSON):[{bank:env.DONASI_BANK,account:env.DONASI_ACCOUNT,holder:env.DONASI_HOLDER}];if(Array.isArray(raw))banks=raw.slice(0,5).filter(b=>b&&typeof b==='object').map(normalize).filter(b=>b.bank&&/^[0-9]{6,30}$/.test(b.account)&&b.holder);}catch{}
 return banks.length?{mode:'live',banks,...(qris?{qris}:{})}:{mode:'unavailable'};
}
export function contact(data) {
 const email=typeof data.email==='string'?data.email.trim():'';
 let wa=typeof data.wa==='string'?data.wa.trim().replace(/[\s()-]/g,''):'';
 if(/^08/.test(wa))wa='+62'+wa.slice(1);
 if(/^628/.test(wa))wa='+'+wa;
 if(email.length>254||!/^[^@\s]+@[^@\s.]+(?:\.[^@\s.]+)+$/.test(email)||!/^\+628[0-9]{7,11}$/.test(wa))return null;
 return {email,wa};
}
export async function handle({ action, method, data={}, auth='', host='' }, { env, db }) {
 const conf=config(env,host);
 if (method==='GET' && action==='config') {
  if(conf.mode==='live'){try{await db.query('SELECT id,email,whatsapp,campaign FROM bun_donations LIMIT 0');}catch{return base(200,{mode:'unavailable'});}}
  return base(200,conf);
 }
 if (conf.mode!=='live') return base(503,{error:'Pencatatan donasi sungguhan belum aktif.'});
 if (['admin','review'].includes(action) && (typeof auth!=='string'||auth.length>300||!timingSafeEqual(digest(auth),digest('Bearer '+env.DONASI_ADMIN_KEY)))) return base(401,{error:'Kunci admin tidak valid.'});
 if (action==='create' && method==='POST') {
  const payer=typeof data.payer==='string'?data.payer.trim().normalize('NFC'):'';
  const contacts=contact(data);
  if(!contacts)return base(400,{error:'Masukkan email dan nomor WhatsApp yang valid.'});
  if(data.method==='qris'&&!conf.qris)return base(400,{error:'QRIS belum tersedia.'});
  if (!uuid.test(data.id)||!Number.isSafeInteger(data.amount)||data.amount<1000||data.amount>100000000||!['transfer','qris'].includes(data.method)||payer.length<2||payer.length>90||/[\x00-\x1f\x7f]/.test(payer)) return base(400,{error:'Periksa nominal, metode, dan nama pengirim.'});
  const campaign=data.campaign??null;
  if(campaign!==null&&!programById(campaign))return base(400,{error:'Program donasi tidak dikenali.'});
  const params=[data.id,data.amount,data.method,payer,contacts.email,contacts.wa,campaign];
  const result=await db.query('INSERT INTO bun_donations(id,amount,method,payer,email,whatsapp,campaign) VALUES ($1,$2,$3,$4,$5,$6,$7) ON CONFLICT (id) DO NOTHING RETURNING *',params);
  if(result.rows.length) return base(201,view(result.rows[0]));
  const existing=(await db.query('SELECT * FROM bun_donations WHERE id=$1',[data.id])).rows[0];
  if(!existing||existing.campaign!==campaign||existing.amount!==data.amount||existing.method!==data.method||existing.payer!==payer||existing.email!==contacts.email||existing.whatsapp!==contacts.wa) return base(409,{error:'Kode ini sudah tercatat dengan rincian berbeda.'});
  return base(200,view(existing));
 }
 if(action==='status' && method==='GET'){
  if(!uuid.test(data.id)) return base(400,{error:'Kode donasi tidak valid.'});
  const row=(await db.query('SELECT * FROM bun_donations WHERE id=$1',[data.id])).rows[0];
  return row?base(200,view(row)):base(404,{error:'Kode donasi belum tercatat.'});
 }
 if(action==='admin' && method==='GET'){
  const [list,totals]=await Promise.all([db.query('SELECT * FROM bun_donations ORDER BY created_at DESC,id DESC LIMIT 100'),db.query("SELECT COALESCE(SUM(amount),0)::text AS total, COUNT(*)::integer AS count FROM bun_donations WHERE status='verified'")]);
  return base(200,{rows:list.rows.map(x=>({...view(x),payer:x.payer,email:x.email,whatsapp:x.whatsapp,settlement_ref:x.settlement_ref})),...totals.rows[0]});
 }
 if(action==='review' && method==='POST'){
  if(!uuid.test(data.id)||!['verified','rejected'].includes(data.status)) return base(400,{error:'Data pemeriksaan tidak valid.'});
  const ref=typeof data.ref==='string'?data.ref.trim().toUpperCase():'';
  if(data.status==='verified' && !/^[A-Z0-9./_-]{4,100}$/.test(ref)) return base(400,{error:'Masukkan referensi mutasi yang unik (4–100 karakter).'});
  try {
   const row=(await db.query("UPDATE bun_donations SET status=$2,settlement_ref=$3,reviewed_at=now() WHERE id=$1 AND status='pending' RETURNING *",[data.id,data.status,data.status==='verified'?ref:null])).rows[0];
   return row?base(200,view(row)):base(409,{error:'Donasi sudah diproses atau tidak ditemukan.'});
  } catch(e) { if(e.code==='23505') return base(409,{error:'Referensi bank atau QRIS ini sudah dipakai.'}); throw e; }
 }
 return base(404,{error:'Aksi tidak tersedia.'});
}
