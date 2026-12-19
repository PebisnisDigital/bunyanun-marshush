import test from 'node:test';
import assert from 'node:assert/strict';
import {readFile} from 'node:fs/promises';
import {randomUUID} from 'node:crypto';
import { PGlite } from '@electric-sql/pglite';
import {config,handle} from '../server/donations.js';
const key='x'.repeat(36);
const host='bunyanun-marshush.com';
const env={DONASI_HOSTS:host,DONASI_LIVE:'1',DATABASE_URL:'local-db',DONASI_ADMIN_KEY:key,DONASI_BANK:'Bank Uji',DONASI_ACCOUNT:'1234567890',DONASI_HOLDER:'Yayasan Uji',DONASI_QRIS_URL:'https://example.com/official.png'};
test('only enabled host with approved bank and database exposes payment destinations',()=>{
 assert.deepEqual(config({...env,DONASI_LIVE:'0'},host),{mode:'unavailable'});
 assert.deepEqual(config({...env,DONASI_ADMIN_KEY:'weak'},host),{mode:'unavailable'});
 assert.deepEqual(config(env,'bunyanun-marshush.vercel.app'),{mode:'unavailable'});
 assert.deepEqual(config(env,'other.example'),{mode:'unavailable'});
 assert.equal(config({...env,DONASI_QRIS_URL:'javascript:alert(1)'},host).qris,undefined);
 const banks=JSON.stringify([{bank:'BCA',account:'000000000',holder:'Pengujian'},{bank:'Mandiri',account:'000000001',holder:'Pengujian'}]);
 assert.equal(config({...env,DONASI_BANKS_JSON:banks},host).banks.length,2);
});
test('full manual donation flow in PostgreSQL',async()=>{
 const db=new PGlite(); try{
 await db.exec(await readFile(new URL('../server/schema.sql',import.meta.url),'utf8'));
 const call=(action,method,data={},auth='')=>handle({action,method,data,auth,host},{env,db});
 const admin='Bearer '+key;
 assert.equal((await call('admin','GET')).status,401);
 const transfer={id:randomUUID(),amount:50000,payer:'Nama Contoh',email:'donor@example.com',wa:'081234567890',method:'transfer'};
 const qris={id:randomUUID(),amount:100000,payer:'Pengirim Uji',email:'tester@example.com',wa:'+6281234567890',method:'qris'};
 assert.equal((await call('create','POST',{...transfer,amount:1000.5})).status,400);
 assert.equal((await call('create','POST',{...transfer,wa:'123'})).status,400);
 assert.equal((await call('create','POST',transfer)).status,201);
 assert.equal((await call('create','POST',transfer)).status,200);
 assert.equal((await call('create','POST',{...transfer,amount:12000})).status,409);
 assert.equal((await call('create','POST',qris)).status,201);
 const publicStatus=(await call('status','GET',{id:transfer.id})).body;
 for(const key of ['payer','email','wa','whatsapp'])assert.equal(publicStatus[key],undefined);
 const records=(await call('admin','GET',{},admin)).body.rows;
 assert.equal(records.find(row=>row.id===transfer.id).whatsapp,'+6281234567890');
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
