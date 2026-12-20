'use strict';
(async()=>{
 let home=null;
 try{home=JSON.parse(document.getElementById('bun-home-data')?.textContent||'null');}catch{}
 const cc=home?.preview?null:await fetch('/api/content.php',{cache:'no-store',credentials:'same-origin'}).then(r=>r.ok?r.json():null).catch(()=>null);
 if(!cc&&!home)return;
 const el=(tag,value,classes)=>{const e=document.createElement(tag);if(value)e.textContent=value;if(classes)e.className=classes;return e;};
 const articles=document.querySelector('#kisah .rail');
 const items=home?.articles??cc?.articles;
 if(articles&&Array.isArray(items)&&items.length){
   const f=document.createDocumentFragment();
   for(const row of items){
      if(!/^[a-z0-9-]{1,140}$/.test(row.slug))continue;
      const tile=el('article','','tile');const link=el('a','','tile-open');link.href='/artikel/'+row.slug;
      const picture=el('img');picture.src='/v3/assets/banner-2.webp';picture.alt='';picture.loading='lazy';picture.referrerPolicy='no-referrer';
      try {if(row.cover_url){const url=new URL(row.cover_url,location.origin);if(url.protocol==='https:')picture.src=url.href;}}catch{}
      const text=el('div','','tile-body');text.append(el('h3',row.title),el('span','Baca selengkapnya','textlink'));
      link.append(picture,text);tile.append(link);f.append(tile);
   }
   if(f.childNodes.length){articles.replaceChildren(f);const all=document.querySelector('#kisah .section-title a');if(all)all.href='/artikel/';}
 }
 if(articles&&home?.articleManual&&Array.isArray(items)&&!items.length)document.getElementById('kisah').hidden=true;
 if(!cc?.analytics || navigator.globalPrivacyControl===true || navigator.doNotTrack==='1')return;
 const key='bunyanun_analytics_choice';const page=document.body.dataset.webPage==='artikel'?'artikel':'beranda';
 let saved=null;try{saved=localStorage.getItem(key);}catch{}
 const box=el('aside','','tracking-pref');box.setAttribute('aria-label','Pilihan analitik');box.setAttribute('role','region');
 const manage=el('button','Preferensi analitik','tracking-manage');manage.type='button';
 const css=el('style');css.textContent='.tracking-pref,.tracking-manage{z-index:30;position:fixed;bottom:66px;right:12px;max-width:min(335px,calc(100vw - 24px));background:#fff;color:#153e35;border:1px solid #cadad3;border-radius:12px;padding:12px;box-shadow:0 5px 18px #0002;font:500 13px/1.45 system-ui}.tracking-pref button{display:inline-block;border:1px solid #a7bcb2;border-radius:7px;background:#f5f9f7;color:#153e35;margin:8px 5px 0 0;padding:8px 12px;font:inherit;cursor:pointer}.tracking-manage{padding:5px 9px;font-size:11px;cursor:pointer}';
 document.head.append(css);
 let sent=false;
 const start=()=>{
   if(sent)return;sent=true;
   fetch('/api/content.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',body:JSON.stringify({page}),keepalive:true}).catch(()=>{});
   if(!/^G-[A-Z0-9]{4,20}$/.test(cc.ga??''))return;
   window.dataLayer=window.dataLayer||[];window.gtag=function(){window.dataLayer.push(arguments);};
   window.gtag('consent','default',{analytics_storage:'granted',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
   window.gtag('js',new Date());window.gtag('config',cc.ga,{send_page_view:false,allow_google_signals:false,allow_ad_personalization_signals:false});
   window.gtag('event','page_view',{page_location:location.origin+location.pathname,page_referrer:'',page_title:page});
   const src=el('script');src.async=true;src.src='https://www.googletagmanager.com/gtag/js?id='+encodeURIComponent(cc.ga);document.head.append(src);
 };
 const choose=on=>{
   try{localStorage.setItem(key,on?'allow':'deny');}catch{}
   box.hidden=true;manage.hidden=false;
   if(on)start();
   else if(sent){
     if(typeof window.gtag==='function')window.gtag('consent','update',{analytics_storage:'denied'});
     try{for(const k of document.cookie.split(';').map(s=>s.trim().split('=')[0]))if(/^_ga(?:_|$)|^_gid$/.test(k))document.cookie=k+'=; Max-Age=0; Path=/; Secure; SameSite=Lax';}catch{}
     location.reload();
   }
 };
 box.append(el('p','Boleh catat kunjungan halaman untuk membantu kami memperbaiki situs?'));
 const accept=el('button','Izinkan'),deny=el('button','Tolak');accept.type=deny.type='button';
 accept.onclick=()=>choose(true);deny.onclick=()=>choose(false);manage.onclick=()=>{manage.hidden=true;box.hidden=false;accept.focus();};
 box.append(accept,deny);box.hidden=saved==='allow'||saved==='deny';manage.hidden=!box.hidden;document.body.append(box,manage);if(saved==='allow')start();
})();
