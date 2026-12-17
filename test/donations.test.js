import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import { PGlite } from '@electric-sql/pglite';
import {config,handle} from '../server/donations.js';
const key='x'.repeat(36);
const env={DONASI_LIVE:'1',DATABASE_URL:'local-db',DONASI_ADMIN_KEY:key,DONASI_BANK:'Bank Uji',DONASI_ACCOUNT:'1234567890',DONASI_HOLDER:'Yayasan Uji',DONASI_QRIS_URL:'https://example.com/official.png'};
test('disabled and incomplete payment configuration fail closed',()=>{
 assert.deepEqual(config({...env,DONASI_LIVE:'0'}),{mode:'unavailable'});
 assert.deepEqual(config({...env,DONASI_QRIS_URL:'javascript:alert(1)'}),{mode:'unavailable'});
 assert.deepEqual(config({...env,DONASI_ADMIN_KEY:'weak'}),{mode:'unavailable'});
});
test('Vercel review only shows simulated payments and never leaks payment details',()=>{
 assert.deepEqual(config(env,'bunyanun-marshush.vercel.app'),{mode:'demo'});
 const branch='bunyanun-marshush-ab123-cuanify25-2175s-projects.vercel.app';
 assert.deepEqual(config({VERCEL_ENV:'preview',VERCEL_URL:branch},branch),{mode:'demo'});
 assert.deepEqual(config({},'bunyanun-marshush.com'),{mode:'unavailable'});
});
test('full manual donation flow in PostgreSQL',async()=>{
 const db=new PGlite(); try{
 await db.exec(await readFile(new URL('../server/schema.sql',import.meta.url),'utf8'));
 const call=(action,method,data={},auth='')=>handle({action,method,data,auth},{env,db});
 const admin='Bearer '+key;
 assert.equal((await call('admin','GET')).status,401);
 const transfer={id:randomUUID(),amount:50000,payer:'Nama Contoh',method:'transfer'};
 const qris={id:randomUUID(),amount:100000,payer:'Pengirim Uji',method:'qris'};
 assert.equal((await call('create','POST',{...transfer,amount:1000.5})).status,400);
 assert.equal((await call('create','POST',transfer)).status,201);
 assert.equal((await call('create','POST',transfer)).status,200);
 assert.equal((await call('create','POST',{...transfer,amount:12000})).status,409);
 assert.equal((await call('create','POST',qris)).status,201);
 assert.equal((await call('status','GET',{id:transfer.id})).body.payer,undefined);
 assert.equal((await call('admin','GET',{},admin)).body.total,'0');
 const verify={id:transfer.id,status:'verified',ref:'REF-TEST-01'};
 assert.equal((await call('review','POST',verify)).status,401);
 const replies=await Promise.all([call('review','POST',verify,admin),call('review','POST',verify,admin)]);
 assert.deepEqual(replies.map(x=>x.status).sort(),[200,409]);
 assert.equal((await call('review','POST',{...verify,id:qris.id},admin)).status,409);
 assert.equal((await call('status','GET',{id:qris.id})).body.status,'pending');
 assert.equal((await call('review','POST',{id:qris.id,status:'rejected'},admin)).status,200);
 const overview=await call('admin','GET',{},admin);
 assert.equal(overview.body.total,'50000'); assert.equal(overview.body.count,1); assert.equal(overview.body.rows.length,2);
 }finally{await db.close();}
});
