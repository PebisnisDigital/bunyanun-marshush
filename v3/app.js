'use strict';
const $ = id => document.getElementById(id);
const homeData = (()=>{try { return JSON.parse($('bun-home-data')?.textContent||'null'); } catch { return null; }})();
const homeEscape = v => String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
if(homeData?.opening&&$('home-opening')) $('home-opening').textContent=homeData.opening;
const homePhoto=(v)=>{
 if(typeof v!=='string')return '';
 if(/^\/home-media\/[1-9]\d{0,9}$/.test(v))return v;
 if(homeData?.preview&&/^\/admin\/\?tab=pengaturan&area=beranda&asset=photo&id=[1-9]\d{0,9}$/.test(v))return v;
 try{const u=new URL(v);return u.protocol==='https:'&&!u.username&&!u.password?u.href:'';}catch{return '';}
};
const openingPhoto=homePhoto(homeData?.photos?.opening);
if(openingPhoto)document.documentElement.style.setProperty('--home-opening-photo','url('+JSON.stringify(openingPhoto)+')');
const DONATION_URL='/donasi/';
const CALCULATOR='/kalkulator-zakat/';
const VIDEO='https://www.youtube.com/@bunyanuntv5534';
const ico = name => `<svg aria-hidden="true"><use href="/assets/icons.svg#${name}"></use></svg>`;
const choices = [
 ['Hadiah Quran','book-open-check','#0572b2','Bantu sediakan mushaf Al-Qur’an untuk santri dan masyarakat yang membutuhkan.'],
 ['Mencetak 1.000 Ulama','graduation-cap','#ef8e2b','Dukung pendidikan dan pembinaan santri yang menekuni ilmu agama.'],
 ['Sedekah Subuh','hand-heart','#21a77b','Kenali cara membantu kebutuhan pendidikan dan pembinaan melalui sedekah rutin.'],
 ['Orang Tua Asuh','users','#2c8fbe','Kenali bentuk dukungan untuk kebutuhan pendidikan santri.'],
 ['Bangun Pesantren','building-2','#c17d22','Bantu menyediakan sarana belajar yang layak untuk para santri.'],
 ['Operasional Pesantren','list-checks','#4299ab','Dukung kebutuhan harian agar kegiatan belajar dan pembinaan tetap berjalan.'],
 ['Zakat','notebook-text','#3d7b70','Pelajari informasi zakat atau hitung perkiraannya di kalkulator.'],
 ['Program Lainnya','panels-top-left','#226ea2','Lihat program donasi pendidikan, dakwah, dan wakaf yang ditayangkan.']
];
const originalBanners = [
 ['Hadiah Quran','Hadiahkan Al-Qur’an','Bantu sediakan mushaf Al-Qur’an.',0],
 ['Pendidikan Santri','Mencetak 1.000 Ulama','Dukung pendidikan calon ulama.',1],
 ['Sedekah Rutin','Sedekah Subuh','Bantu kebutuhan harian pesantren.',2],
 ['Wakaf Pesantren','Bangun Pesantren','Bantu sediakan sarana belajar santri.',3]
];
const descriptions=Object.fromEntries(choices.map(([title,,,desc])=>[title,desc]));
Object.assign(descriptions,{
 'Zakat Maal':'Pelajari zakat harta. Periksa dulu perhitungan zakat Anda melalui Kalkulator Zakat.',
 'Wakaf Sarana Ibadah':'Dukung penyediaan dan perawatan sarana ibadah untuk kegiatan di pesantren.',
 'Wakaf Pembangunan Asrama Yatim':'Informasi tentang penggalangan dana untuk pembangunan asrama yatim.',
 'Kabar Pesantren':'Baca artikel dan kabar dari Bunyanun Marshush.',
 'Video Inspiratif':'Lihat dokumentasi dan video dari kanal YouTube Bunyanun Marshush.',
 'Dukungan CSR':'Hubungi pengurus untuk membahas dukungan perusahaan bagi pendidikan Islam dan dakwah.',
 'Cara Berdonasi':'Pilih program dan baca tujuan serta penggunaan dananya. Jika pembayaran tersedia, buka formulir program, isi nominal dan data diri, lalu ikuti petunjuk pembayaran.',
 'Doa-doa Orang Baik':'Bagian doa dari program donasi dapat dilihat di situs resmi.',
 'Tentang Bunyanun Marshush':'Bunyanun Marshush mengajak masyarakat mendukung pendidikan Islam dan dakwah. Pengurus berlokasi di Hegarmanah, Paratag, Kecamatan Cilengkrang, Kabupaten Bandung.',
 'Kontak Pengurus':'WhatsApp: 0821-1500-319. Instagram: @pesantrenagro.'
});
const campaignTitles=new Set([...choices.slice(0,6).map(c=>c[0]),'Zakat Maal','Wakaf Sarana Ibadah','Wakaf Pembangunan Asrama Yatim']);
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
const track=$('banner-track'),scroller=$('scroller'),drawer=$('drawer'),view=$('page-view');
const slidePic=i=>`/assets/banner-${i+1}.webp`;
const wa='https://wa.me/628211500319';
const clean=q=>q.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
const slug=q=>clean(q).replace(/[’']/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
const detail=t=>`#detail/${slug(t)}`;
const catalog=[
  {key:'program',title:'Program Donasi',items:choices.slice(0,6).map(c=>c[0]),image:0,note:'Kenali kategori bantuan untuk pendidikan, dakwah, dan kebutuhan santri.'},
  {key:'pilihan',title:'Program Pilihan',items:['Zakat Maal','Wakaf Sarana Ibadah','Wakaf Pembangunan Asrama Yatim'],image:2,note:'Pilihan zakat dan wakaf yang tercantum di situs resmi. Cek ketersediaan kampanye kepada pengurus.'},
  {key:'artikel',title:'Artikel',items:['Kabar Pesantren'],image:1,note:'Baca artikel dan kabar Bunyanun Marshush.'},
  {key:'zakat',title:'Zakat',items:['Zakat Maal'],image:2,note:'Untuk menghitung zakat, gunakan Kalkulator Zakat.'},
  {key:'kemitraan',title:'Corporate Social Responsibility (CSR)',items:['Dukungan CSR'],image:3,note:'Informasi kemitraan untuk pendidikan Islam dan dakwah.'},
  {key:'panduan',title:'Panduan Donasi',items:['Cara Berdonasi','Video Inspiratif','Doa-doa Orang Baik'],image:2,note:'Panduan berdonasi, dokumentasi, dan informasi untuk donatur.'}
];
const topics=new Map();
for(const group of catalog)for(const t of group.items)if(!topics.has(slug(t)))topics.set(slug(t), {t,group,desc:descriptions[t]});
for(const t of ['Tentang Bunyanun Marshush','Kontak Pengurus'])topics.set(slug(t),{t,desc:descriptions[t]});
const byGroup=key=>catalog.find(x=>x.key===key);
const toGroup=key=>({program:'/program/',artikel:'/artikel/',zakat:'/kategori/zakat/'}[key]||`#jelajah/${key}`);
const categoryLinks=['/campaign/zakat-maal/','/campaign/seribu-rupiah-untuk-lahirnya-seribu-ulama/',...choices.slice(2,6).map(c=>detail(c[0])),toGroup('zakat'),toGroup('program')];
const thumb=(src,alt='')=>`<img src="${src}" loading="lazy" decoding="async" alt="${alt}">`;
const banners=Array.isArray(homeData?.slides)?homeData.slides:originalBanners.map(([label,title,caption,preset])=>({label,title,caption,preset}));
const presetLinks=['Hadiah Quran','Mencetak 1.000 Ulama','Sedekah Subuh','Bangun Pesantren'];
function getSlide(i,clone=false){
 const slide=banners[i];
 const preset=Number.isInteger(slide.preset)&&slide.preset>=0&&slide.preset<presetLinks.length?slide.preset:-1;
 const art=Math.max(0,preset);
 const dest=slide.program;
 const href=dest?(/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(dest)?'/campaign/'+dest+'/':'/program/'):(preset<0?'/program/':detail(presetLinks[preset]));
 const title=homeEscape(slide.title),label=homeEscape(slide.label),caption=homeEscape(slide.caption);
 const pic=homeEscape(homePhoto(slide.image)||slidePic(art));
 return `<a class="banner banner-${art}" data-real="${i}" ${clone?'aria-hidden="true" tabindex="-1"':'aria-label="'+title+'"'} href="${href}" draggable="false"><img src="${pic}" loading="lazy" decoding="async" referrerpolicy="no-referrer" alt=""><span class="banner-copy">${label?'<small>'+label+'</small>':''}<strong>${title}</strong>${caption?'<em>'+caption+'</em>':''}</span></a>`;
}
const count=banners.length,auto=$('autoplay'),dotsEl=$('dots'),tools=$('banner-tools');
let resizeBanner=()=>{};
if(count===0){$('banners').hidden=true;}
else if(count===1){track.innerHTML=getSlide(0);track.tabIndex=-1;track.removeAttribute('aria-label');tools.hidden=true;}
else {
track.innerHTML=getSlide(count-1,true)+banners.map((_,i)=>getSlide(i)).join('')+getSlide(0,true);
dotsEl.innerHTML=banners.map((_,i)=>`<button type="button" aria-label="Ke slide ${i+1}" aria-current="${i===0}" data-dot="${i}"></button>`).join('');
const dots=[...dotsEl.children];
let physical=1,logical=0, settleTimer=0,holdUntil=0,paused=reduced.matches,dragging=false,blockClickUntil=0;
const limit=(v,a,b)=>Math.max(a,Math.min(b,v));
const markDot=i=>{
 if(i===logical)return;
 logical=i; dots.forEach((d,j)=>d.setAttribute('aria-current',String(i===j)));
};
const trackWidth=()=>Math.max(1,track.clientWidth);
function moveSlide(index,manual=false,instant=false){
 physical=limit(index,0,count+1);
 if(manual)holdUntil=performance.now()+8500;
 track.scrollTo({left:physical*trackWidth(),behavior:instant||reduced.matches?'instant':'smooth'});
 if(instant)markDot((physical+count-1)%count);
}
function finishSlide(){
 if(dragging)return;
 const at=limit(Math.round(track.scrollLeft/trackWidth()),0,count+1);
 if(at===0||at===count+1)moveSlide(at===0?count:1,false,true);
 else{physical=at;markDot(at-1);}
}
function advance(by,user){
 finishSlide();moveSlide(physical+by,user);
}
track.addEventListener('scroll',()=>{
 const at=limit(Math.round(track.scrollLeft/trackWidth()),0,count+1);
 markDot((at+count-1)%count);
 clearTimeout(settleTimer);settleTimer=setTimeout(finishSlide,190);
},{passive:true});
track.addEventListener('scrollend',finishSlide);
dots.forEach((d,i)=>d.onclick=()=>{finishSlide();moveSlide(i+1,true);});
track.addEventListener('keydown',e=>{if(['ArrowRight','ArrowLeft'].includes(e.key)){e.preventDefault();advance(e.key==='ArrowRight'?1:-1,true);}});
track.addEventListener('pointerdown',()=>holdUntil=performance.now()+8500,{passive:true});
let drag=null;
track.addEventListener('dragstart',e=>e.preventDefault());
track.addEventListener('pointerdown',e=>{
 if(e.pointerType!=='mouse'||e.button!==0)return;
 drag={id:e.pointerId,x:e.clientX,from:track.scrollLeft,idx:Math.round(track.scrollLeft/trackWidth())};
});
track.addEventListener('pointermove',e=>{
 if(!drag||e.pointerId!==drag.id)return;
 if(!e.buttons){drag=null;dragging=false;track.classList.remove('is-dragging');finishSlide();return;}
 if(Math.abs(e.clientX-drag.x)<7&&!dragging)return;
 if(!dragging){
  dragging=true;track.classList.add('is-dragging');
  track.setPointerCapture(e.pointerId);
 }
 track.scrollLeft=drag.from+drag.x-e.clientX;
});
function endDrag(e){
 if(!drag||e.pointerId!==drag.id)return;
 const d=drag;drag=null;
 if(!dragging)return;
 dragging=false;track.classList.remove('is-dragging');
 const dx=e.clientX-d.x;
 blockClickUntil=performance.now()+350;
 const approximate=Math.round(track.scrollLeft/trackWidth());
 const next=Math.abs(dx)>=38&&approximate===d.idx?d.idx+(dx<0?1:-1):approximate;
 moveSlide(next,true);
}
track.addEventListener('pointerup',endDrag);
track.addEventListener('pointercancel',endDrag);
track.addEventListener('pointerleave',()=>{if(!dragging)drag=null;});
track.addEventListener('click',e=>{if(performance.now()<blockClickUntil){e.preventDefault();e.stopPropagation();}},true);
function syncAuto(){auto.textContent=paused?'Putar':'Jeda';auto.setAttribute('aria-label',paused?'Putar banner otomatis':'Jeda pergantian banner');}
auto.onclick=()=>{paused=!paused;syncAuto();holdUntil=performance.now()+4000;};
reduced.addEventListener('change',e=>{if(e.matches)paused=true;syncAuto();});
syncAuto();
requestAnimationFrame(()=>moveSlide(1,false,true));
setInterval(()=>{
 const r=track.getBoundingClientRect();
 if(!paused&&!document.hidden&&view.hidden&&!drawer.open&&!dragging&&!track.matches(':hover,:focus-within')&&r.bottom>50&&r.top<innerHeight*.82&&performance.now()>holdUntil)advance(1,false);
},4800);
resizeBanner=()=>moveSlide(logical+1,false,true);
}

$('categories').innerHTML=choices.map(([t,i,c],n)=>`<a href="${categoryLinks[n]}"><span class="category-icon" style="--icon:${c}">${ico(i)}</span>${t}</a>`).join('');
const header=(group,label=group.title,actionLabel='Lihat Semua')=>`<div class="section-title"><h2>${label}</h2><a class="textlink" href="${toGroup(group.key)}">${actionLabel}</a></div>`;
const posterChoice={'Hadiah Quran':0,'Mencetak 1.000 Ulama':1,'Sedekah Subuh':2,'Bangun Pesantren':3};
const artFor=(t,group,i)=>slidePic(posterChoice[t]??((group.image+i)%4));
const cardRail=(g,kind)=>`<div class="rail" tabindex="0" aria-label="Geser ${g.title}">${g.items.map((t,i)=>`<article class="tile ${kind==='program'?'pillar-card':''}"><a class="tile-open" href="${detail(t)}">${thumb(artFor(t,g,i))}<div class="tile-body"><h3>${t}</h3><span class="${kind==='program'?'tile-action':'textlink'}">${kind==='program'?'Lihat Program':'Baca selengkapnya'}</span></div></a></article>`).join('')}</div>`;
const textRows=g=>g.items.map((t,i)=>`<a class="news-row" href="${detail(t)}">${thumb(artFor(t,g,i))}<span><strong>${t}</strong><small>${g.title}</small></span></a>`).join('');
// Public videos embedded on the official Bunyanun Marshush homepage.
const officialVideos=[
 ['uOYH5rcXJZ8','Doa Bersama Peletakan Batu Pertama'],
 ['GjrqXkq9PmE','Pengukuran Lahan Pembangunan Pesantren']
];
const videos=officialVideos.map(([id,title])=>`<article class="bun-video"><div class="bun-video-player"><button type="button" data-bun-video="${id}" aria-label="Putar ${title}"><img src="/v3/assets/video-${id}.jpg" width="320" height="180" loading="lazy" decoding="async" alt=""><span class="bun-video-play" aria-hidden="true">▶</span></button></div><div class="bun-video-meta"><h3>${title}</h3><a href="https://www.youtube.com/watch?v=${id}" target="_blank" rel="noopener noreferrer">Tonton di YouTube</a></div></article>`).join('');
const featuredMarkup=Array.isArray(homeData?.programs)
 ? homeData.programs.filter(row=>/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(row.slug)).map(row=>{
    const src=typeof row.image==='string'&&row.image.startsWith('/')&&!row.image.startsWith('//')?homeEscape(row.image):slidePic(1);
    return '<a class="news-row" href="/campaign/'+row.slug+'/"><img src="'+src+'" loading="lazy" decoding="async" alt=""><span><strong>'+homeEscape(row.title)+'</strong><small>'+homeEscape(row.summary)+'</small></span></a>';
 }).join('')
 : null;
const faqRows=['Cara Berdonasi','Video Inspiratif','Doa-doa Orang Baik'].map(t=>`<a class="faq-row" href="${detail(t)}">${ico('info')}<span>${t}</span>${ico('arrow-right')}</a>`).join('');
const articles=byGroup('artikel'),pg=byGroup('program'),featured=byGroup('pilihan'),zakat=byGroup('zakat'),csr=byGroup('kemitraan'),guide=byGroup('panduan');
$('sections').innerHTML=
`<section class="section" id="kisah">${header(articles,'Bacaan Inspiratif')}${cardRail(articles,'story')}</section>
<section class="section" id="program">${header(pg,'Kategori Donasi','Lihat Semua Program')}${cardRail(pg,'program')}</section>
<section class="section" id="berita"><div class="section-title"><h2>Program Unggulan</h2><a class="textlink" href="/program/">Lihat Semua</a></div>${featuredMarkup??'<a class="news-row" href="/campaign/seribu-rupiah-untuk-lahirnya-seribu-ulama/"><img src="/v3/migrasi/ulama.webp" loading="lazy" decoding="async" alt=""><span><strong>Seribu Rupiah untuk Lahirnya Seribu Ulama</strong><small>Pendidikan dan pembinaan santri</small></span></a><a class="news-row" href="/campaign/zakat-maal/"><img src="/v3/migrasi/quran.webp" loading="lazy" decoding="async" alt=""><span><strong>Hadiahkan Al-Qur’an, Alirkan Pahala Dakwah</strong><small>Mushaf untuk santri dan masyarakat</small></span></a>'}</section>
<section class="section" id="artikel">${header(zakat)}${textRows(zakat)}</section>
<section class="section" id="kemitraan">${header(csr)}<div class="feature">${thumb(homeEscape(homePhoto(homeData?.photos?.csr)||slidePic(0)))}<div><h3>Dukungan CSR</h3><p>Hubungi pengurus untuk membahas dukungan bagi pendidikan Islam dan dakwah.</p><a class="feature-link" href="${detail('Dukungan CSR')}">Info Kemitraan</a></div></div></section>
<section class="section" id="video"><div class="section-title"><h2>Video Inspiratif</h2><a class="textlink" href="${VIDEO}" target="_blank" rel="noopener noreferrer">Kanal YouTube</a></div><div class="bun-video-grid">${videos}</div></section>
<section class="section" id="informasi-donatur">${header(guide,'Informasi Donatur')}<div class="faq-rows">${faqRows}</div></section>
<section class="section" id="cerita"><div class="section-title"><h2>Doa-doa Orang Baik</h2></div><div class="vision"><p>Kenali cerita dan doa yang menyertai program donasi.</p><a class="textlink" href="${detail('Doa-doa Orang Baik')}">Lihat Informasi</a></div></section>
<section id="syarat" class="section"><div class="section-title"><h2>Salurkan Donasi</h2></div><div class="app-box">${ico('hand-heart')}<h3>Dukung Pendidikan dan Dakwah</h3><p>Pilih program yang ingin Anda bantu dan lihat rencana penggunaan dananya.</p><a class="app-link" id="apply-now" href="/program/">Lihat Program Donasi</a></div></section>`;
for(const id of homeData?.hidden??[])if($(id))$(id).hidden=true;
if(featuredMarkup==='')$('berita').hidden=true;
$('video').addEventListener('click',event=>{
 const button=event.target.closest('button[data-bun-video]');
 if(!button)return;
 const video=officialVideos.find(([id])=>id===button.dataset.bunVideo);
 if(!video)return;
 const [id,title]=video;
 const frame=document.createElement('iframe');
 frame.title=title;
 frame.referrerPolicy='strict-origin-when-cross-origin';
 frame.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';
 frame.allowFullscreen=true;
 frame.src='https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&playsinline=1&rel=0';
 button.replaceWith(frame);
 frame.focus({preventScroll:true});
});
$('drawer-links').innerHTML=[
 ['Beranda','#beranda'],['Program Donasi',toGroup('program')],['Artikel',toGroup('artikel')],['Kalkulator Zakat',CALCULATOR],['Donasi',DONATION_URL],['Tentang Bunyanun Marshush','/tentang/'],['Kontak Pengurus',detail('Kontak Pengurus')]
].map(([t,u])=>`<a href="${u}">${t}</a>`).join('');

let raf=0;
const body=document.body;
const clamped=n=>Math.max(0,Math.min(1,n));
function motion(){
 raf=0;
 const y=Math.max(0,scroller.scrollTop);
 const size=Math.max(1,scroller.clientHeight);
 const p=y/size, narrow=innerWidth<=600;
 const fade=clamped((p-.018)/.20), blend=fade*fade*(3-2*fade);
 const hump=Math.max(0,1-Math.abs(p-.21)/.18);
 body.style.setProperty('--hero-show',reduced.matches?(p<.20?'1':'0'):String(1-blend));
 body.style.setProperty('--cue-show',reduced.matches?(p<.38?'1':'0'):String(clamped((.40-p)/.23)));
 body.style.setProperty('--cue-visibility',p<.40?'visible':'hidden');
 body.style.setProperty('--stage-show',reduced.matches?(p<.20?'0':'1'):String(clamped(p/.095)));
 body.style.setProperty('--scene-blur',reduced.matches?'0px':(hump*10.4).toFixed(2)+'px');
 body.style.setProperty('--scene-scale',reduced.matches?'1':String(1+hump*.025));
 body.style.setProperty('--scene-shift',reduced.matches?'0px':(-Math.min(y*.11,31)).toFixed(1)+'px');
 const past=p>(narrow?.29:.14);
 body.classList.toggle('past-intro',past);
 $('dock').hidden=!past&&!route;
}
function queueMotion(){if(!raf)raf=requestAnimationFrame(motion);}
scroller.addEventListener('scroll',queueMotion,{passive:true});
window.addEventListener('resize',()=>{queueMotion();resizeBanner();},{passive:true});
reduced.addEventListener('change',queueMotion);
function jump(id){
 const t=document.getElementById(id.slice(1));
 if(!t)return;
 const dest=id==='#beranda'?$('search-start'):t;
 scroller.scrollTo({top:Math.max(0,dest.getBoundingClientRect().top+scroller.scrollTop-(id==='#intro'?0:54)),behavior:reduced.matches?'instant':'smooth'});
}
document.querySelector('.swipe').onclick=()=>jump('#beranda');
$('menu').onclick=()=>{drawer.showModal();$('menu').setAttribute('aria-expanded','true');};
drawer.addEventListener('close',()=>$('menu').setAttribute('aria-expanded','false'));

const historyKey='bunyanV31';
const viewTitle=$('view-title'),viewBody=$('view-body');
const homeUI=[document.querySelector('.top'),scroller,$('help')];
const routeFrom=()=>/^#(cari|jelajah\/[a-z0-9-]+|detail\/[a-z0-9-]+)$/.test(location.hash)?location.hash:'';
const locBase=()=>location.pathname+location.search;
const tabsState=()=>history.state?.[historyKey] ? history.state : {[historyKey]:true,depth:0,homeY:0,viewY:0,q:''};
let route='',lastHomeTrigger=null;
const actionsFor=t=>{
 if(['Kontak Pengurus','Dukungan CSR'].includes(t))return `<a class="view-action" href="${wa}">Hubungi Pengurus di WhatsApp</a>`;
 if(t==='Kabar Pesantren')return `<a class="view-action" href="/artikel/">Baca Artikel</a>`;
 if(t==='Video Inspiratif')return `<a class="view-action" href="${VIDEO}">Buka Kanal YouTube</a>`;
 if(t==='Doa-doa Orang Baik')return `<a class="view-action" href="/program/">Lihat Program</a>`;
 if(t==='Zakat Maal')return `<a class="view-action" href="${CALCULATOR}">Buka Kalkulator Zakat</a>`;
 const localCampaign={'Hadiah Quran':'zakat-maal','Mencetak 1.000 Ulama':'seribu-rupiah-untuk-lahirnya-seribu-ulama'}[t];
 if(localCampaign)return `<a class="view-action" href="/campaign/${localCampaign}/">Buka Halaman Program</a>`;
 if(t==='Tentang Bunyanun Marshush')return '<a class="view-action" href="/tentang/">Buka Tentang Bunyanun Marshush</a>';
 if(campaignTitles.has(t))return '<a class="view-action" href="/program/">Lihat Daftar Program</a>';
 if(t==='Cara Berdonasi')return `<a class="view-action" href="${DONATION_URL}">Buka Formulir Donasi</a>`;
 return '';
};
const listItem=item=>`<a class="view-result" href="${detail(item.t)}"><div><strong>${item.t}</strong><small>${item.group?.title||'Informasi Bunyanun'}</small></div>${ico('arrow-right')}</a>`;
const searchTags=['Quran','Sedekah','Orang Tua Asuh','Wakaf','Zakat'];
function matchTopic(item,words){
 const hay=clean([item.t,item.desc,item.group?.title,item.group?.key].filter(Boolean).join(' '));
 const q=clean(words.trim());
 if(hay.includes(q))return true;
 return false;
}
function renderSearch(state,focus){
 viewTitle.textContent='Cari Program';
 viewBody.innerHTML=`<label class="view-search">${ico('search')}<input id="catalog-search" type="search" inputmode="search" autocomplete="off" placeholder="Cari program dan informasi…" aria-label="Cari program dan informasi"></label><div id="catalog-out"></div><p class="a11y" id="search-count" aria-live="polite"></p>`;
 const input=$('catalog-search'), results=$('catalog-out'), status=$('search-count');
 input.value=state.q||'';
 const paint=()=>{
  const q=input.value.trim();
  if(!q){
   status.textContent='';
   results.innerHTML=`<div class="search-idle">${ico('search')}<h3>Mulai Pencarian Anda</h3><p>Temukan program donasi, panduan, dan artikel.</p><div class="suggestions">${searchTags.map((t,i)=>`<button type="button" data-suggest="${i}">${t}</button>`).join('')}</div></div>`;
   return;
  }
  const found=[...topics.values()].filter(x=>matchTopic(x,q));
  status.textContent=found.length+' hasil pencarian';
  if(!found.length){results.innerHTML='<div class="search-idle"><h3>Belum ada hasil</h3><p>Coba kata lain, misalnya Qur’an, Sedekah, atau Zakat.</p></div>';return;}
  results.innerHTML=`<h3 class="results-title">Hasil pencarian</h3><div class="view-list">${found.map(listItem).join('')}</div>`;
 };
 input.addEventListener('input',()=>{history.replaceState({...tabsState(),q:input.value,viewY:0},'',location.href);view.scrollTop=0;paint();});
 results.addEventListener('click',e=>{
  const opt=e.target.closest('[data-suggest]');if(!opt)return;
  input.value=searchTags[Number(opt.dataset.suggest)];
  input.dispatchEvent(new Event('input',{bubbles:true}));input.focus({preventScroll:true});
 });
 paint();
 if(focus)requestAnimationFrame(()=>input.focus({preventScroll:true}));
}
function renderCatalog(key){
 const g=byGroup(key);
 if(!g){renderMissing();return;}
 viewTitle.textContent=g.title;
 viewBody.innerHTML=`<div class="view-cover">${thumb(slidePic(g.image))}<span>Ilustrasi</span></div><p class="view-summary">${g.note}</p><div class="view-list">${g.items.map(t=>listItem(topics.get(slug(t)))).join('')}</div>${key==='zakat'?'<a class="view-action" href="'+CALCULATOR+'">Buka Kalkulator Zakat</a>':''}`;
}
function renderDetail(key){
 const item=topics.get(key);
 if(!item){renderMissing();return;}
 viewTitle.textContent=item.t;
 const group=item.group;
 const cover=group?`<div class="view-cover">${thumb(artFor(item.t,group,group.items.indexOf(item.t)))}<span>Ilustrasi</span></div>`:'';
 viewBody.innerHTML=`${cover}<article class="view-article"><p>${item.desc||''}</p>${group?'<a class="textlink" href="'+toGroup(group.key)+'">'+group.title+'</a>':''}</article>${actionsFor(item.t)}<p class="view-source">Informasi dari Bunyanun Marshush.</p>`;
}
function renderMissing(){viewTitle.textContent='Topik tidak ditemukan';viewBody.innerHTML='<p class="view-summary">Buka daftar Pilihan Program untuk melanjutkan.</p><a class="view-action" href="/program/">Buka Program</a>';}
function renderRoute(next,{focus=false}={}){
 const st=tabsState(),wasRoute=route;
 route=next;
 view.hidden=!route;
 if(route)$('dock').hidden=false;
 homeUI.forEach(x=>x.inert=Boolean(route));
 body.classList.toggle('view-open',Boolean(route));
 if(!route){
  motion();
  if(wasRoute){scroller.scrollTo({top:st.homeY||0,behavior:'instant'});queueMotion();lastHomeTrigger?.focus({preventScroll:true});}
  return;
 }
 view.scrollTop=0;
 if(route==='#cari')renderSearch(st,focus);
 else if(route.startsWith('#jelajah/'))renderCatalog(route.split('/')[1]);
 else renderDetail(route.split('/')[1]);
 if(st.viewY)view.scrollTop=st.viewY;
 if(focus&&route!=='#cari')requestAnimationFrame(()=>viewTitle.focus({preventScroll:true}));
}
function go(next,source){
 if(!next||route===next)return;
 const st=tabsState();
 if(!route)lastHomeTrigger=source||null;
 const saved={...st,homeY:route?st.homeY:scroller.scrollTop,viewY:route?view.scrollTop:0};
 history.replaceState(saved,'',location.href);
 history.pushState({[historyKey]:true,depth:(st.depth||0)+1,homeY:saved.homeY,viewY:0,q:''},'',locBase()+next);
 renderRoute(next,{focus:true});
}
function back(){
 const st=tabsState();
 if(st.depth>0){history.back();return;}
 history.replaceState({...st,depth:0,viewY:0},'',locBase());
 renderRoute('');
}
$('view-back').onclick=back;
$('help').onclick=()=>go(detail('Kontak Pengurus'),$('help'));
window.addEventListener('popstate',()=>renderRoute(routeFrom(),{focus:true}));
window.addEventListener('keydown',e=>{if(e.key==='Escape'&&route){e.preventDefault();back();}});
document.addEventListener('click',e=>{
 const close=e.target.closest('.close');
 if(close)return close.closest('dialog').close();
 if(e.target===drawer)return drawer.close();
 const link=e.target.closest('a[href^="#"]');
 if(!link||e.defaultPrevented||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
 const to=link.getAttribute('href');
 if(!to)return;
 e.preventDefault();
 if(drawer.open)drawer.close();
 if(/^#(cari|jelajah\/|detail\/)/.test(to))go(to,link.closest('dialog')?$('menu'):link);
 else if(/^#[a-z0-9-]+$/.test(to))jump(to);
});
history.scrollRestoration='manual';
if(!history.state?.[historyKey])history.replaceState(tabsState(),'',location.href);
motion();
renderRoute(routeFrom());
if(location.hash==='#video')requestAnimationFrame(()=>jump('#video'));

if(homeData?.preview){paused=true;requestAnimationFrame(()=>{jump('#beranda',true);});}
