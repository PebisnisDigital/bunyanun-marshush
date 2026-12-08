'use strict';
const $ = (id) => document.getElementById(id);
const ico = name => `<svg aria-hidden="true"><use href="assets/icons.svg#${name}"></use></svg>`;
const pic = (i) => `assets/sample-${((i+4)%4)+1}.webp`;
const choices = [
  ['Persiapan Al-Azhar','graduation-cap','#0572b2','Pembinaan satu tahun bagi calon santri yang ingin mempersiapkan diri untuk seleksi kuliah.'],
  ['Bahasa Arab','languages','#ef8e2b','Latihan percakapan, membaca, dan memahami bahasa Arab.'],
  ['Tahfizh','book-open-check','#21a77b','Pendampingan hafalan dan murajaah secara terarah.'],
  ['Kitab Kuning','book-open','#2c8fbe','Kajian dasar dan latihan memahami teks klasik.'],
  ['Ilmu Alat','notebook-text','#c17d22','Pengantar nahwu dan shorof dalam pembelajaran.'],
  ['Asrama','building-2','#4299ab','Kenali contoh informasi asrama dan kehidupan santri.'],
  ['Pembinaan','users','#3d7b70','Pembiasaan adab, disiplin, dan kemandirian.'],
  ['Syarat','list-checks','#226ea2','Lihat contoh persyaratan dan penjelasan tahapan seleksi.']
];
const banners = [
  ['Program Persiapan','Menuju Al-Azhar','Mulai dari pembinaan yang terarah.',0],
  ['Bekal Santri','Bahasa Arab Intensif','Belajar mendengar, membaca, dan berbicara.',2],
  ['Suasana Pesantren','Belajar dan Bertumbuh','Pembinaan untuk kemandirian santri.',1],
  ['Jalur Seleksi','Kenali Syaratnya','Cek informasi sebelum mempersiapkan diri.',3]
];
const cards = [
  ['Pilihan Program','Persiapan Kuliah Al-Azhar','Bahasa Arab Intensif','Pendampingan Tahfizh','Pengantar Kitab Kuning','Pembinaan Kemandirian'],
  ['Kisah Santri','Hari pertama di lingkungan pesantren','Belajar bahasa Arab dengan teman sebaya','Cara membangun kebiasaan murajaah'],
  ['Berita Terkini','Mengenal kegiatan pembinaan santri','Contoh jadwal belajar di asrama','Ruang belajar dan kegiatan bersama'],
  ['Inspirasi','Bekal untuk penuntut ilmu','Menjaga konsistensi hafalan','Persiapan belajar satu tahun'],
  ['Berita Kemitraan','Program kolaborasi pendidikan','Ruang belajar komunitas'],
  ['Video','Tur suasana pembelajaran','Kegiatan harian santri','Latihan bahasa Arab']
];
const details=$('details');
function show(title,body){
  $('detail-title').textContent=title;
  $('detail-body').textContent=body;
  if(!details.open)details.showModal();
}
function opt(title){return choices.find(c=>c[0]===title)?.[3]||'Ini contoh konten untuk menguji tampilan V3. Informasi resmi program akan diisi dari materi pesantren.'}
const track=$('banner-track');
track.innerHTML=banners.map(([k,t,d,i],n)=>`<button type="button" class="banner" data-title="${t}" data-desc="${d}"><img src="${pic(i)}" alt="" ${n?'loading="lazy"':''}><span class="banner-copy"><small>${k}</small><strong>${t}</strong><em>${d}</em></span></button>`).join('');
$('dots').innerHTML=banners.map((v,i)=>`<button type="button" aria-label="Ke slide ${i+1}" aria-current="${i===0}"></button>`).join('');
let slide=0, manualUntil=0;
const reduced=matchMedia('(prefers-reduced-motion: reduce)');
function go(i, user=false){
  if(user) manualUntil=Date.now()+8500;
  track.scrollTo({left:track.clientWidth*((i+4)%4),behavior:reduced.matches?'instant':'smooth'});
}
track.addEventListener('scroll',()=>{
 const n=Math.min(3,Math.round(track.scrollLeft/Math.max(1,track.clientWidth)));
 if(n!==slide){slide=n;[...$('dots').children].forEach((el,i)=>el.setAttribute('aria-current',String(i===slide)))}
},{passive:true});
[...$('dots').children].forEach((e,i)=>e.onclick=()=>go(i,true));
track.addEventListener('pointerdown',()=>manualUntil=Date.now()+8500,{passive:true});
track.addEventListener('keydown',e=>{if(['ArrowRight','ArrowLeft'].includes(e.key)){e.preventDefault();go(slide+(e.key==='ArrowRight'?1:-1),true);}});
setInterval(()=>{if(!reduced.matches&&!document.hidden&&!details.open&&document.body.classList.contains('past-intro')&&Date.now()>manualUntil&&!track.matches(':hover,:focus-within'))go(slide+1)},4700);
$('categories').innerHTML=choices.map(([t,i,c,d])=>`<button type="button" data-title="${t}" data-desc="${d}"><span class="category-icon" style="--icon:${c}">${ico(i)}</span>${t}</button>`).join('');
const head=(title,more=false)=>`<div class="section-title"><h2>${title}</h2>${more?`<button class="textlink" type="button" data-title="${title}">Lihat Semua</button>`:''}</div>`;
const carousel=(items,kind)=>`<div class="rail" tabindex="0" aria-label="Geser untuk melihat lebih banyak">${items.map((t,i)=>`<article class="tile">${kind==='video'?`<div class="video-thumb" style="background-image:url(${pic(i)})">${ico('play')}</div>`:`<img src="${pic(i)}" loading="lazy" alt="">`}${kind==='program'?`<span class="tag">Top #${i+1}</span>`:''}<div class="tile-body"><h3>${t}</h3>${kind==='program'?`<p class="stats">Program <b>Info Demo</b></p>`:kind==='news'?'<p>Contoh artikel · Demo V3</p>':''}<button type="button" class="${kind==='program'?'tile-action':'textlink'}" data-title="${t}">${kind==='video'?'Lihat contoh':kind==='program'?'Lihat Program':'Baca selengkapnya'}</button></div></article>`).join('')}</div>`;
const news=items=>items.map((t,i)=>`<button type="button" class="news-row" data-title="${t}"><img src="${pic(i)}" loading="lazy" alt=""><span><strong>${t}</strong><small>Materi contoh · Demo V3</small></span></button>`).join('');
$('sections').innerHTML=
`<section class="section" id="kisah">${head(cards[1][0],true)}${carousel(cards[1].slice(1),'news')}</section>
<section class="section" id="program">${head('Program Pilihan Hari Ini')}${carousel(cards[0].slice(1),'program')}<button type="button" class="wide-btn" data-title="Daftar program">Lihat Program Lainnya</button></section>
<section class="section" id="berita">${head(cards[2][0])}${news(cards[2].slice(1))}<button type="button" class="wide-btn" data-title="Berita Terkini">Lihat Berita Terkini Lainnya</button></section>
<section class="section" id="artikel">${head(cards[3][0])}${news(cards[3].slice(1))}<button type="button" class="wide-btn" data-title="Inspirasi">Lihat Inspirasi Lainnya</button></section>
<section class="section" id="kemitraan">${head('Kemitraan Pendidikan')}<div class="feature"><img src="${pic(1)}" loading="lazy" alt=""><div><h3>Kolaborasi untuk pendidikan santri</h3><p>Contoh area informasi mitra dan kegiatan pesantren.</p><button type="button" data-title="Kemitraan Pendidikan">Lihat Program Kemitraan</button></div></div></section>
<section class="section" id="kabar-mitra">${head(cards[4][0],true)}${carousel(cards[4].slice(1),'news')}</section>
<section class="section" id="video">${head(cards[5][0],true)}${carousel(cards[5].slice(1),'video')}</section>
<section class="section" id="cerita">${head('Suara Santri')}<div class="rail" tabindex="0" aria-label="Contoh catatan santri">${['Mulai belajar secara bertahap.','Jaga semangat belajar bersama.','Satu langkah kecil setiap hari.'].map((t,i)=>`<div class="tile note"><strong><span class="avatar">${i+1}</span>Catatan Contoh</strong><p>${t}</p></div>`).join('')}</div></section>
<section id="syarat" class="section">${head('Informasi Pendaftaran')}<div class="app-box">${ico('graduation-cap')}<h3>Program Persiapan Kuliah</h3><p>Pelajari contoh panduan dan syarat sebelum mendaftar.</p><button type="button" data-title="Informasi Pendaftaran">Buka panduan demo</button></div></section>`;
const drawer=$('drawer');
$('drawer-links').innerHTML=[['Beranda','#beranda'],['Profil Pesantren','#kontak'],['Program','#program'],['Kisah Santri','#kisah'],['Berita','#berita'],['Inspirasi','#artikel'],['Kemitraan','#kemitraan'],['Video','#video'],['Syarat Pendaftaran','#syarat'],['Kontak','#kontak']].map(([t,u])=>`<a href="${u}">${t}</a>`).join('');
const scroller=$('scroller');
function jump(id){
 const t=document.querySelector(id);
 if(!t)return;
 const y=t.getBoundingClientRect().top+scroller.scrollTop-(id==='#intro'?0:50);
 scroller.scrollTo({top:y,behavior:reduced.matches?'instant':'smooth'});
}
function dockState(){
 const state=$('intro').getBoundingClientRect().bottom < innerHeight*.63;
 document.body.classList.toggle('past-intro',state);
 $('dock').hidden=!state;
}
scroller.addEventListener('scroll',dockState,{passive:true});
window.addEventListener('resize',dockState,{passive:true});
window.addEventListener('pageshow',dockState,{passive:true});
document.querySelector('.swipe').onclick=()=> jump('#beranda');
$('menu').onclick=()=>{drawer.showModal();$('menu').setAttribute('aria-expanded','true');};
drawer.addEventListener('close',()=>$('menu').setAttribute('aria-expanded','false'));
$('primary').onclick=()=>show('Informasi Pendaftaran','Pendaftaran belum dibuka di demo ini. Tidak ada pengumpulan data.');
$('about').onclick=()=>show('Profil Pesantren','Ini prototipe Bunyanun Marshush. Identitas dan materi di halaman ini digunakan untuk meninjau tampilan.');
$('help').onclick=()=>show('Bantuan Demo','Gunakan menu, tombol geser, atau pencarian untuk meninjau isi prototipe.');
document.addEventListener('click',e=>{
 const closer=e.target.closest('.close');
 if(closer)return closer.closest('dialog').close();
 if(e.target===drawer||e.target===details)return e.target.close();
 const link=e.target.closest('a[href^="#"]');
 if(link){e.preventDefault();if(drawer.open)drawer.close();return jump(link.hash)}
 const button=e.target.closest('[data-title]');
 if(button)show(button.dataset.title,button.dataset.desc||opt(button.dataset.title));
});
$('search').addEventListener('input',e=>{
 const query=e.target.value.trim().toLocaleLowerCase('id');
 const results=$('search-results');results.hidden=!query;
 const found=choices.filter(c=>c[0].toLocaleLowerCase('id').includes(query));
 results.replaceChildren(...found.map(c=>{
  const el=document.createElement('button');el.type='button';el.textContent=c[0];el.dataset.title=c[0];el.dataset.desc=c[3];return el;
 }));
 if(query&&!found.length)results.textContent='Tidak ada contoh program yang cocok.';
});
dockState();
