'use strict';
const $ = (id) => document.getElementById(id);
const REGISTRATION_URL = 'https://cosmic-creponne-cb49f8.netlify.app/';
function openRegistration(){ window.location.assign(REGISTRATION_URL); }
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
  ['Fasilitas Santri','SPP Bulanan Gratis','Asrama dan makan disediakan.',2],
  ['Kurikulum','5 Pilar Pembinaan','Dari bahasa Arab hingga adab.',1],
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
const details=$('details');
function show(title,body){
  $('detail-title').textContent=title;
  $('detail-body').textContent=body;
  const note=$('detail-note');
  note.replaceChildren();
  if(title==='Kontak Panitia'||title==='Informasi Pendaftaran'||title==='Bagaimana Cara Mendaftar?'){
    const link=document.createElement('a');
    link.textContent=title==='Kontak Panitia'?'Buka WhatsApp Panitia':'Buka Formulir Pendaftaran';
    link.href=title==='Kontak Panitia'?'https://wa.me/628211500319':REGISTRATION_URL;
    link.target='_blank';link.rel='noopener noreferrer';
    note.append(link);
  }else{
    note.textContent='Sumber: situs Pesantren Agro Bunyanun Marshush.';
  }
  if(!details.open)details.showModal();
}
function opt(title){return descriptions[title]||choices.find(c=>c[0]===title)?.[3]||'Informasi Program Persiapan Kuliah Al-Azhar, Pesantren Agro Bunyanun Marshush.'}
const track=$('banner-track');
track.innerHTML=banners.map(([k,t,d,i],n)=>`<button type="button" class="banner" data-title="${t}" data-desc="${opt(t)}"><img src="${pic(i)}" alt="" ${n?'loading="lazy"':''}><span class="banner-copy"><small>${k}</small><strong>${t}</strong><em>${d}</em></span></button>`).join('');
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
const carousel=(items,kind)=>`<div class="rail" tabindex="0" aria-label="Geser untuk melihat lebih banyak">${items.map((t,i)=>`<article class="tile">${kind==='video'?`<div class="video-thumb" style="background-image:url(${pic(i)})">${ico('book-open')}</div>`:`<img src="${pic(i)}" loading="lazy" alt="">`}${kind==='program'?`<span class="tag">Pilar ${i+1}</span>`:''}<div class="tile-body"><h3>${t}</h3>${kind==='program'?`<p class="stats">Kurikulum <b>Program I'dad</b></p>`:kind==='news'?'<p>Pesantren Agro Bunyanun Marshush</p>':''}<button type="button" class="${kind==='program'?'tile-action':'textlink'}" data-title="${t}">${kind==='video'?'Baca Jawaban':kind==='program'?'Lihat Program':'Baca selengkapnya'}</button></div></article>`).join('')}</div>`;
const news=items=>items.map((t,i)=>`<button type="button" class="news-row" data-title="${t}"><img src="${pic(i)}" loading="lazy" alt=""><span><strong>${t}</strong><small>Program Persiapan Al-Azhar</small></span></button>`).join('');
$('sections').innerHTML=
`<section class="section" id="kisah">${head(cards[1][0],true)}${carousel(cards[1].slice(1),'news')}</section>
<section class="section" id="program">${head(cards[0][0])}${carousel(cards[0].slice(1),'program')}<button type="button" class="wide-btn" data-title="5 Pilar Pembinaan">Tentang Lima Pilar</button></section>
<section class="section" id="berita">${head(cards[2][0])}${news(cards[2].slice(1))}<button type="button" class="wide-btn" data-title="Fasilitas">Lihat Informasi Fasilitas</button></section>
<section class="section" id="artikel">${head(cards[3][0])}${news(cards[3].slice(1))}<button type="button" class="wide-btn" data-title="Syarat Calon Santri">Lihat Semua Syarat</button></section>
<section class="section" id="kemitraan">${head('Kualifikasi Beasiswa')}<div class="feature"><img src="${pic(1)}" loading="lazy" alt=""><div><h3>Jalur Rekomendasi ke Al-Azhar</h3><p>Rekomendasi dinilai selama pembinaan. Tidak menjamin beasiswa atau kelulusan seleksi di Mesir.</p><button type="button" data-title="Kualifikasi Beasiswa">Lihat Kualifikasi</button></div></div></section>
<section class="section" id="kabar-mitra">${head(cards[4][0],true)}${carousel(cards[4].slice(1),'news')}</section>
<section class="section" id="video">${head(cards[5][0],true)}${carousel(cards[5].slice(1),'video')}</section>
<section class="section" id="cerita">${head('Visi dan Nilai Pesantren')}<div class="rail" tabindex="0" aria-label="Visi dan nilai pesantren">${[['Visi','Mencetak satu juta penghafal Al-Qur’an dan seribu ulama.'],['Keutamaan Ilmu','Dalam hadis riwayat Muslim, Allah memudahkan jalan menuju surga bagi orang yang menempuh jalan untuk mencari ilmu.']].map(([label,t],i)=>`<div class="tile note"><strong><span class="avatar">${i+1}</span>${label}</strong><p>${t}</p></div>`).join('')}</div></section>
<section id="syarat" class="section">${head('Informasi Pendaftaran')}<div class="app-box">${ico('graduation-cap')}<h3>Program Persiapan Kuliah</h3><p>Untuk kelas 12 dan lulusan SMA, MA, SMK, atau sederajat.</p><button type="button" id="apply-now">Isi Formulir Pendaftaran</button></div></section>`;
const drawer=$('drawer');
$('drawer-links').innerHTML=[['Beranda','#beranda'],['Profil Pesantren','#kontak'],['Program','#program'],['Tentang Program','#kisah'],['Fasilitas','#berita'],['Syarat Calon Santri','#artikel'],['Kualifikasi Beasiswa','#kemitraan'],['Pertanyaan Umum','#video'],['Syarat Pendaftaran','#syarat'],['Kontak','#kontak']].map(([t,u])=>`<a href="${u}">${t}</a>`).join('');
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
$('primary').onclick=openRegistration;
$('apply-now').onclick=openRegistration;
$('about').onclick=()=>show('Profil Pesantren',opt('Profil Pesantren'));
$('help').onclick=()=>show('Kontak Panitia',opt('Kontak Panitia'));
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
 if(query&&!found.length)results.textContent='Tidak ada topik yang cocok.';
});
dockState();
