import pg from 'pg';
import {handle} from '../server/donations.js';
let pool;
export default async function handler(req,res){
 res.setHeader('Cache-Control','no-store');
 res.setHeader('X-Content-Type-Options','nosniff');
 const action=typeof req.query?.action==='string'?req.query.action:'';
 try{
  let data=req.query??{};
  if(req.method==='POST'){
   if(!/^application\/json(?:;|$)/i.test(req.headers['content-type']||'')) return res.status(415).json({error:'Format tidak didukung.'});
   const raw=typeof req.body==='string'?req.body:JSON.stringify(req.body??null);
   if(Buffer.byteLength(raw)>4096) return res.status(413).json({error:'Data terlalu besar.'});
   try{data=JSON.parse(raw);}catch{return res.status(400).json({error:'Data tidak valid.'});}
   if(!data||typeof data!=='object'||Array.isArray(data)) return res.status(400).json({error:'Data tidak valid.'});
  }
  const db={query:(sql,args)=>(pool??=new pg.Pool({connectionString:process.env.DATABASE_URL,max:2,connectionTimeoutMillis:4000,idleTimeoutMillis:5000,statement_timeout:7000})).query(sql,args)};
  const result=await handle({action,method:req.method,data,auth:req.headers.authorization,host:String(req.headers.host||'').toLowerCase()},{env:process.env,db});
  return res.status(result.status).json(result.body);
 }catch(e){console.error('donation request failed',e.code||'internal');return res.status(503).json({error:'Layanan sedang tidak tersedia. Coba lagi nanti.'});}
}
