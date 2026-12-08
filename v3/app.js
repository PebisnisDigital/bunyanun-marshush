'use strict';
const $ = (id) => document.getElementById(id);
const REGISTRATION_URL = 'https://cosmic-creponne-cb49f8.netlify.app/';
const ico = name => `<svg aria-hidden="true"><use href="assets/icons.svg#${name}"></use></svg>`;
const pic = (i) => `assets/sample-${((i+4)%4)+1}.webp`;
const choices = [
  ["Program I'dad",'graduation-cap','#0572b2','Program satu tahun di asrama Pesantren Agro Bunyanun Marshush untuk kelas 12 dan lulusan SMA, MA, SMK, atau sederajat yang ingin mempersiapkan seleksi kuliah ke Al-Azhar, Kairo.'],
  ['Bahasa Arab','languages','#ef8e2b','Pelatihan membaca, menulis, menyimak, dan berbicara dalam bahasa Arab, termasuk latihan muhadatsah.'],
  ['Tahfizh','book-open-check','#21a77b','Menambah hafalan Al-Qur’an, menjaga hafalan lewat murajaah, memperbaiki tajwid, dan membiasakan adab terhadap Al-Qur’an.'],
  ['Kitab Kuning','book-open','#2c8fbe','Kajian literatur Islam klasik sebagai pengantar untuk memahami fikih, akidah, dan hadis.'],
  ['Ilmu Alat','notebook-text','#c17d22','Pendalaman nahwu, shorof, kosakata, dan kaidah bahasa untuk membaca literatur Arab.'],
  ['Fasilitas','building-2','#4299ab','Situs program menyebut SPP bulanan, asrama, dan makan gratis selama pembinaan satu tahun. Kitab dan modul pembelajaran disiapkan sendiri oleh santri.'],
  ['Beasiswa','users','#3d7b70','Rekomendasi untuk beasiswa ke Al-Azhar ditentukan berdasarkan capaian dan penilaian selama pembinaan. Rekomendasi bukan jaminan lolos seleksi atau mendapat beasiswa di Mesir.'],
  ['Syarat','list-checks','#226ea2','Kelas 12 atau lulusan SMA, MA, SMK, atau sederajat; memiliki hafalan Al-Qur’an dasar, memahami dasar nahwu–shorof, mampu bercakap bahasa Arab dasar, dan siap menaati aturan pesantren.']
];
const banners = [
  ["Program I'dad",'Menuju Al-Azhar Kairo','Persiapan intensif satu tahun.',0],
  ['Fasilitas Santri','SPP Bulanan Gratis','Asrama dan makan disediakan.',1],
  ['Kurikulum','5 Pilar Pembinaan','Dari bahasa Arab hingga adab.',2],
  ['Persiapan Seleksi','Cek Syarat Masuk','Untuk kelas 12 dan lulusan sederajat.',3]
];
const cards = [
  ['5 Pilar Pembinaan','Bahasa Arab','Ilmu Alat','Kitab Kuning','Tahfizh','Akhlak & Kepribadian'],
  ["Tentang Program I'dad",'Persiapan Satu Tahun','Lingkungan Pesantren','Pendampingan Intensif','Persiapan Kuliah di Mesir'],
  ['Fasilitas Pesantren','SPP Bulanan Gratis','Asrama Santri','Konsumsi Harian','Kitab dan Modul'],
  ['Syarat Calon Santri','Kelas 12 atau Lulusan Sederajat','Hafalan Al-Qur’an Dasar','Dasar Nahwu dan Shorof','Muhadatsah Dasar','Komitmen Santri'],
  ['Aspek Penilaian Beasiswa','Prestasi Akademik','Bahasa Arab & Ilmu Alat','Tahfizh & Turats','Akhlak & Kedisiplinan','Rekomendasi Resmi'],
  ['Pertanyaan Umum','Berapa Biaya SPP?','Berapa Lama Program?','Bagaimana Cara Mendaftar?','Apa yang Tidak Ditanggung?']
];
const descriptions = {
  'Menuju Al-Azhar Kairo':choices[0][3],
  'Persiapan Satu Tahun':choices[0][3],
  "Tentang Program I'dad":choices[0][3],
  'Lingkungan Pesantren':'Pembinaan berlangsung di lingkungan pesantren agro, dengan rutinitas ibadah, belajar, dan kedisiplinan.',
  'Pendampingan Intensif':'Ustadz dan pembina membimbing santri secara tatap muka. Kurikulum diarahkan untuk menyiapkan santri menghadapi seleksi Al-Azhar.',
  'Persiapan Kuliah di Mesir':'Santri mendapat persiapan akademik, bahasa Arab, tahfizh, serta arahan pemberkasan beasiswa.',
  'SPP Bulanan Gratis':'Tidak ada SPP bulanan selama satu tahun Program Persiapan Al-Azhar di pesantren. Ini bukan pernyataan bahwa biaya kuliah atau keberangkatan ke Mesir ditanggung.',
  'Asrama Santri':'Santri tinggal di asrama selama program. Hunian mendukung kegiatan belajar, menghafal, dan ibadah.',
  'Konsumsi Harian':'Senin dan Kamis makan dua kali (sahur dan berbuka). Pada hari lain, makan tiga kali sehari.',
  'Kitab dan Modul':'Kitab dirosah dan modul belajar tidak termasuk pembiayaan program dan disiapkan sendiri oleh santri.',
  'Akhlak & Kepribadian':'Pembinaan adab menuntut ilmu, kedisiplinan, tanggung jawab, dan kemandirian untuk belajar maupun menjalani kehidupan di Kairo.',
  '5 Pilar Pembinaan':'Bahasa Arab, ilmu alat, kitab kuning, tahfizh, serta pembinaan akhlak dan kepribadian menjadi lima pilar Program Persiapan Al-Azhar.',
  'Cek Syarat Masuk':choices[7][3],
  'Syarat Calon Santri':choices[7][3],
  'Kelas 12 atau Lulusan Sederajat':'Siswa kelas 12 atau lulusan SMA, MA, SMK, atau sederajat yang bersedia mengikuti pembinaan satu tahun penuh.',
  'Hafalan Al-Qur’an Dasar':'Calon santri memiliki hafalan dasar dan kemauan untuk menambah serta menjaga hafalannya.',
  'Dasar Nahwu dan Shorof':'Calon santri memahami konsep dasar nahwu dan shorof.',
  'Muhadatsah Dasar':'Calon santri mampu melakukan percakapan dasar dalam bahasa Arab.',
  'Komitmen Santri':'Calon santri bersedia mengikuti aturan dan kebiasaan disiplin pesantren selama pembinaan.',
  'Kualifikasi Beasiswa':choices[6][3],
  'Aspek Penilaian Beasiswa':'Penilaian meliputi prestasi akademik, bahasa Arab dan ilmu alat, tahfizh dan penguasaan kitab, akhlak dan kedisiplinan, serta rekomendasi tim pembina.',
  'Prestasi Akademik':'Perkembangan akademik dinilai melalui evaluasi berkala selama program.',
  'Bahasa Arab & Ilmu Alat':'Penilaian mencakup percakapan aktif, tata bahasa, dan pemahaman nahwu serta shorof.',
  'Tahfizh & Turats':'Pembina menilai kelancaran hafalan dan pemahaman dasar terhadap kitab kuning.',
  'Akhlak & Kedisiplinan':'Adab kepada guru, sikap harian, kerapian, kedisiplinan, dan keaktifan menjadi bagian dari penilaian.',
  'Rekomendasi Resmi':'Surat rekomendasi diberikan melalui Ustadz, pembina, dan tim seleksi pesantren berdasarkan hasil evaluasi.',
  'Informasi Pendaftaran':'Isi Formulir Pendaftaran Online melalui tautan di bawah. Hubungi panitia di 0821-1500-319 jika ada pertanyaan.',
  'Profil Pesantren':"Visi Pesantren Agro Bunyanun Marshush: mencetak satu juta penghafal Al-Qur’an dan seribu ulama. Salah satu program yang ditampilkan di situs ini adalah I'dad Al-Azhar.",
  'Kontak Panitia':'WhatsApp panitia: 0821-1500-319. Instagram: @pesantrenagro.',
  'Pertanyaan Umum':'Topik yang sering ditanyakan: biaya program, kitab dan modul, durasi pembinaan, dan cara mendaftar.'
};
descriptions['Berapa Biaya SPP?']=descriptions['SPP Bulanan Gratis'];
descriptions['Apa yang Tidak Ditanggung?']=descriptions['Kitab dan Modul'];
descriptions['Berapa Lama Program?']=descriptions['Persiapan Satu Tahun'];
descriptions['Bagaimana Cara Mendaftar?']=descriptions['Informasi Pendaftaran'];
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
const track=$('banner-track'),scroller=$('scroller'),drawer=$('drawer'),view=$('page-view');
const slidePic=i=>`assets/banner-${i+1}.webp`;
const wa='https://wa.me/628211500319';
const clean=q=>q.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
const slug=q=>clean(q).replace(/[’']/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
const detail=t=>`#detail/${slug(t)}`;
const catalog=[
  {key:'pilar',title:cards[0][0],items:cards[0].slice(1),image:2,note:'Lima fokus pembinaan selama satu tahun Program I’dad.'},
  {key:'program',title:cards[1][0],items:cards[1].slice(1),image:0,note:'Kenali tujuan program, lingkungan asrama, dan cara pembinaannya.'},
  {key:'fasilitas',title:cards[2][0],items:cards[2].slice(1),image:1,note:'Lihat yang disediakan selama program dan yang perlu disiapkan santri.'},
  {key:'syarat',title:cards[3][0],items:cards[3].slice(1),image:3,note:'Periksa kelayakan awal sebelum membuka formulir pendaftaran.'},
  {key:'beasiswa',title:cards[4][0],items:cards[4].slice(1),image:0,note:'Rekomendasi tidak menjamin penerimaan universitas atau pendanaan di Mesir.'},
  {key:'faq',title:cards[5][0],items:cards[5].slice(1),image:3,note:'Jawaban singkat tentang biaya, durasi, dan alur pendaftaran.'}
];
const topics=new Map();
for(const group of catalog)for(const t of group.items)topics.set(slug(t), {t,group,desc:descriptions[t]||choices.find(c=>c[0]===t)?.[3]});
for(const t of ['Profil Pesantren','Kontak Panitia'])topics.set(slug(t),{t,desc:descriptions[t]});
const byGroup=key=>catalog.find(x=>x.key===key);
const toGroup=key=>`#jelajah/${key}`;
const categoryLinks=['#jelajah/program',detail('Bahasa Arab'),detail('Tahfizh'),detail('Kitab Kuning'),detail('Ilmu Alat'),'#jelajah/fasilitas','#jelajah/beasiswa','#jelajah/syarat'];
const thumb=(src,alt='')=>`<img src="${src}" loading="lazy" decoding="async" alt="${alt}">`;
function getSlide(i,clone=false){
 const [k,t,d,art]=banners[i];
 const href=['#jelajah/program','#jelajah/fasilitas','#jelajah/pilar','#jelajah/syarat'][i];
 return `<a class="banner banner-${art}" data-real="${i}" ${clone?'aria-hidden="true" tabindex="-1"':'aria-label="'+t+'"'} href="${href}" draggable="false">${thumb(slidePic(art))}<span class="banner-copy"><small>${k}</small><strong>${t}</strong><em>${d}</em></span></a>`;
}
const count=banners.length;
track.innerHTML=getSlide(count-1,true)+banners.map((_,i)=>getSlide(i)).join('')+getSlide(0,true);
$('dots').innerHTML=banners.map((_,i)=>`<button type="button" aria-label="Ke slide ${i+1}" aria-current="${i===0}" data-dot="${i}"></button>`).join('');
const dots=[...$('dots').children],auto=$('autoplay');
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

$('categories').innerHTML=choices.map(([t,i,c],n)=>`<a href="${categoryLinks[n]}"><span class="category-icon" style="--icon:${c}">${ico(i)}</span>${t}</a>`).join('');
const header=(group,label=group.title)=>`<div class="section-title"><h2>${label}</h2><a class="textlink" href="${toGroup(group.key)}">Lihat Semua</a></div>`;
const wide=group=>`<a class="wide-btn" href="${toGroup(group.key)}">Lihat ${group.title}</a>`;
const posterChoice={
 'Persiapan Satu Tahun':0,'Lingkungan Pesantren':1,'Pendampingan Intensif':2,'Persiapan Kuliah di Mesir':3,
 'Bahasa Arab':2,'Ilmu Alat':3,'Kitab Kuning':2,'Tahfizh':1,'Akhlak & Kepribadian':0,
 'SPP Bulanan Gratis':0,'Asrama Santri':1,'Konsumsi Harian':1,'Kitab dan Modul':2
};
const artFor=(t,group,i)=>slidePic(posterChoice[t]??((group.image+i)%4));
const cardRail=(g,kind)=>`<div class="rail" tabindex="0" aria-label="Geser ${g.title}">${g.items.map((t,i)=>`<article class="tile ${kind==='program'?'pillar-card':''}"><a class="tile-open" href="${detail(t)}">${thumb(artFor(t,g,i))}${kind==='program'?`<span class="tag">Pilar ${i+1}</span>`:''}<div class="tile-body"><h3>${t}</h3><span class="${kind==='program'?'tile-action':'textlink'}">${kind==='program'?'Lihat Program':'Baca selengkapnya'}</span></div></a></article>`).join('')}</div>`;
const textRows=g=>g.items.map((t,i)=>`<a class="news-row" href="${detail(t)}">${thumb(artFor(t,g,i))}<span><strong>${t}</strong><small>${g.title}</small></span></a>`).join('');
const faqRows=byGroup('faq').items.map(t=>`<a class="faq-row" href="${detail(t)}">${ico('info')}<span>${t}</span>${ico('arrow-right')}</a>`).join('');
const pg=byGroup('program'),cur=byGroup('pilar'),f=byGroup('fasilitas'),sr=byGroup('syarat'),g=byGroup('beasiswa'),fq=byGroup('faq');
$('sections').innerHTML=
`<section class="section" id="kisah">${header(pg)}${cardRail(pg,'story')}</section>
<section class="section" id="program">${header(cur)}${cardRail(cur,'program')}${wide(cur)}</section>
<section class="section" id="berita">${header(f)}${textRows(f)}</section>
<section class="section" id="artikel">${header(sr)}${textRows(sr)}</section>
<section class="section" id="kemitraan">${header(g,'Kualifikasi Beasiswa')}<div class="feature">${thumb(slidePic(0))}<div><h3>Jalur Rekomendasi ke Al-Azhar</h3><p>Penilaian berlangsung selama pembinaan. Rekomendasi bukan jaminan diterima atau mendapat beasiswa.</p><a class="feature-link" href="${toGroup('beasiswa')}">Lihat Kriteria</a></div></div></section>
<section class="section" id="video">${header(fq)}<div class="faq-rows">${faqRows}</div></section>
<section class="section" id="cerita"><div class="section-title"><h2>Visi Pesantren</h2></div><div class="vision"><p>Mencetak satu juta penghafal Al-Qur’an dan seribu ulama.</p><a class="textlink" href="${detail('Profil Pesantren')}">Profil Pesantren</a></div></section>
<section id="syarat" class="section"><div class="section-title"><h2>Informasi Pendaftaran</h2></div><div class="app-box">${ico('graduation-cap')}<h3>Program Persiapan Kuliah</h3><p>Untuk kelas 12 dan lulusan SMA, MA, SMK, atau sederajat.</p><a class="app-link" id="apply-now" href="${REGISTRATION_URL}">Isi Formulir Pendaftaran</a></div></section>`;
$('drawer-links').innerHTML=[
 ['Beranda','#beranda'],['Profil Pesantren',detail('Profil Pesantren')],['Tentang Program',toGroup('program')],['5 Pilar Pembinaan',toGroup('pilar')],['Fasilitas',toGroup('fasilitas')],['Syarat Calon Santri',toGroup('syarat')],['Kualifikasi Beasiswa',toGroup('beasiswa')],['Pertanyaan Umum',toGroup('faq')],['Kontak Panitia',detail('Kontak Panitia')]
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
 $('dock').hidden=!past;
}
function queueMotion(){if(!raf)raf=requestAnimationFrame(motion);}
scroller.addEventListener('scroll',queueMotion,{passive:true});
window.addEventListener('resize',()=>{queueMotion();moveSlide(logical+1,false,true);},{passive:true});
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
const homeUI=[document.querySelector('.top'),scroller,$('dock'),$('help')];
const routeFrom=()=>/^#(cari|jelajah\/[a-z0-9-]+|detail\/[a-z0-9-]+)$/.test(location.hash)?location.hash:'';
const locBase=()=>location.pathname+location.search;
const tabsState=()=>history.state?.[historyKey] ? history.state : {[historyKey]:true,depth:0,homeY:0,viewY:0,q:''};
let route='',lastHomeTrigger=null;
const actionsFor=t=>{
 if(t==='Kontak Panitia')return `<a class="view-action" href="${wa}">Hubungi Panitia di WhatsApp</a>`;
 if(t==='Bagaimana Cara Mendaftar?')return `<a class="view-action" href="${REGISTRATION_URL}">Isi Formulir Pendaftaran</a>`;
 return '';
};
const listItem=item=>`<a class="view-result" href="${detail(item.t)}"><div><strong>${item.t}</strong><small>${item.group?.title||'Informasi Pesantren'}</small></div>${ico('arrow-right')}</a>`;
const searchTags=['Bahasa Arab','Biaya','Syarat','Beasiswa','Tahfizh'];
function matchTopic(item,words){
 const aliases={Biaya:'spp kitab modul biaya',Syarat:'syarat masuk kelas 12 lulusan pendaftaran',Beasiswa:'rekomendasi beasiswa'};
 const hay=clean([item.t,item.desc,item.group?.title,item.group?.key].filter(Boolean).join(' '));
 const q=clean(words.trim());
 if(hay.includes(q))return true;
 return Boolean(aliases[words.trim()]?.split(' ').some(k=>hay.includes(k)));
}
function renderSearch(state,focus){
 viewTitle.textContent='Cari Program';
 viewBody.innerHTML=`<label class="view-search">${ico('search')}<input id="catalog-search" type="search" inputmode="search" autocomplete="off" placeholder="Cari topik pesantren…" aria-label="Cari topik pesantren"></label><div id="catalog-out"></div><p class="a11y" id="search-count" aria-live="polite"></p>`;
 const input=$('catalog-search'), results=$('catalog-out'), status=$('search-count');
 input.value=state.q||'';
 const paint=()=>{
  const q=input.value.trim();
  if(!q){
   status.textContent='';
   results.innerHTML=`<div class="search-idle">${ico('search')}<h3>Mulai Pencarian Anda</h3><p>Temukan program, fasilitas, syarat, dan beasiswa.</p><div class="suggestions">${searchTags.map((t,i)=>`<button type="button" data-suggest="${i}">${t}</button>`).join('')}</div></div>`;
   return;
  }
  const found=[...topics.values()].filter(x=>matchTopic(x,q));
  status.textContent=found.length+' hasil pencarian';
  if(!found.length){results.innerHTML='<div class="search-idle"><h3>Belum ada hasil</h3><p>Coba kata lain, misalnya Tahfizh, SPP, atau Beasiswa.</p></div>';return;}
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
 viewBody.innerHTML=`<div class="view-cover">${thumb(slidePic(g.image))}<span>Ilustrasi</span></div><p class="view-summary">${g.note}</p><div class="view-list">${g.items.map(t=>listItem(topics.get(slug(t)))).join('')}</div>${key==='syarat'?'<a class="view-action" href="'+REGISTRATION_URL+'">Isi Formulir Pendaftaran</a>':''}`;
}
function renderDetail(key){
 const item=topics.get(key);
 if(!item){renderMissing();return;}
 viewTitle.textContent=item.t;
 const group=item.group;
 const cover=group?`<div class="view-cover">${thumb(artFor(item.t,group,group.items.indexOf(item.t)))}<span>Ilustrasi</span></div>`:'';
 viewBody.innerHTML=`${cover}<article class="view-article"><p>${item.desc||''}</p>${group?'<a class="textlink" href="'+toGroup(group.key)+'">'+group.title+'</a>':''}</article>${actionsFor(item.t)}<p class="view-source">Informasi dari Pesantren Agro Bunyanun Marshush.</p>`;
}
function renderMissing(){viewTitle.textContent='Topik tidak ditemukan';viewBody.innerHTML='<p class="view-summary">Buka daftar Pilihan Program untuk melanjutkan.</p><a class="view-action" href="#jelajah/program">Buka Program</a>';}
function renderRoute(next,{focus=false}={}){
 const st=tabsState(),wasRoute=route;
 route=next;
 view.hidden=!route;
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
$('help').onclick=()=>go(detail('Kontak Panitia'),$('help'));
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
